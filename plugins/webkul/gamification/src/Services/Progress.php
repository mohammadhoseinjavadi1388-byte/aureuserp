<?php

namespace Webkul\Gamification\Services;

use Carbon\CarbonImmutable;
use Webkul\Gamification\Enums\CommitmentStatus;
use Webkul\Gamification\Models\Commitment;
use Webkul\Gamification\Models\PointEntry;
use Webkul\Gamification\Settings\GamificationSettings;

/**
 * A person's own progress: points, level and the chain of days they kept.
 * Nothing here compares one person with another.
 */
class Progress
{
    protected const FREEZE_WINDOW_DAYS = 30;

    protected const LOOK_BACK_DAYS = 400;

    public function __construct(protected Clock $clock, protected DaysOff $daysOff) {}

    public function totalPoints(int $userId): int
    {
        return (int) PointEntry::query()->where('user_id', $userId)->sum('points');
    }

    public function pointsBetween(int $userId, CarbonImmutable $from, CarbonImmutable $to): int
    {
        return (int) PointEntry::query()
            ->where('user_id', $userId)
            ->whereDate('occurred_on', '>=', $from->toDateString())
            ->whereDate('occurred_on', '<=', $to->toDateString())
            ->sum('points');
    }

    /**
     * @return array{level: int, points: int, floor: int, ceiling: int|null, percent: int, to_next: int|null}
     */
    public function level(int $points): array
    {
        $thresholds = array_values(array_map('intval', settings(GamificationSettings::class)->level_thresholds)) ?: [0];

        sort($thresholds);

        $index = 0;

        foreach ($thresholds as $position => $threshold) {
            if ($points >= $threshold) {
                $index = $position;
            }
        }

        $floor = $thresholds[$index];
        $ceiling = $thresholds[$index + 1] ?? null;

        return [
            'level'   => $index + 1,
            'points'  => $points,
            'floor'   => $floor,
            'ceiling' => $ceiling,
            'percent' => $ceiling === null ? 100 : (int) floor(($points - $floor) * 100 / max(1, $ceiling - $floor)),
            'to_next' => $ceiling === null ? null : $ceiling - $points,
        ];
    }

    /**
     * The chain of kept days, counted back from today.
     *
     * A day is kept when the person finished at least one of their things for that day,
     * or earned points on that day. A kept day stays kept: points taken back later go out
     * of the total, not out of the day. Days off never break the chain and never add to it:
     * the weekly days off, the person's approved leave and the public holidays of their
     * company. A missed working day is forgiven while forgiveness is left (a fixed number in
     * any 30 days); the first missed day with none left ends the chain. Today never breaks
     * it: the day is not over.
     *
     * @return array{days: int, is_kept_today: bool, is_work_day: bool, forgiven: int, forgiveness_left: int, week: array<int, array{date: string, state: string}>}
     */
    public function streak(int $userId): array
    {
        $today = $this->clock->today();
        $since = $today->subDays(self::LOOK_BACK_DAYS);
        $kept = $this->keptDays($userId, $since);
        $daysOff = $this->daysOff->forUser($userId, $since, $today);
        $allowance = (int) settings(GamificationSettings::class)->streak_freezes_per_month;

        $days = 0;
        $forgivenDates = [];
        $states = [];
        $cursor = $today;

        for ($step = 0; $step <= self::LOOK_BACK_DAYS; $step++) {
            $date = $cursor->toDateString();

            if (isset($kept[$date])) {
                $days++;
                $states[$date] = 'kept';
            } elseif ($step === 0) {
                $states[$date] = $this->isWorkDay($cursor, $daysOff) ? 'open' : 'off';
            } elseif (! $this->isWorkDay($cursor, $daysOff)) {
                $states[$date] = 'off';
            } elseif ($this->forgivenWithin($forgivenDates, $cursor) < $allowance) {
                $forgivenDates[] = $cursor;
                $states[$date] = 'forgiven';
            } else {
                break;
            }

            $cursor = $cursor->subDay();
        }

        $forgivenInChain = $this->trimTrailingForgiveness($states);

        return [
            'days'             => $days,
            'is_kept_today'    => isset($kept[$today->toDateString()]),
            'is_work_day'      => $this->isWorkDay($today, $daysOff),
            'forgiven'         => $forgivenInChain,
            'forgiveness_left' => max(0, $allowance - $this->forgivenWithin($this->datesWithState($states, 'forgiven'), $today->subDays(self::FREEZE_WINDOW_DAYS - 1))),
            'week'             => $this->lastSevenDays($today, $states, $kept, $daysOff),
        ];
    }

    /**
     * A day on which the person is expected to work: a weekly working day that is neither
     * covered by their approved leave nor a public holiday.
     *
     * @param  array<string, true>  $daysOff
     */
    protected function isWorkDay(CarbonImmutable $day, array $daysOff): bool
    {
        return $this->clock->isWorkDay($day) && ! isset($daysOff[$day->toDateString()]);
    }

    /**
     * A day is kept by a finished commitment of that day, or by any award written on that
     * day that carried points. Whether the award was taken back later does not matter:
     * the reversal is a row of its own day, and a past day is never rewritten.
     *
     * @return array<string, true> dates (Y-m-d) the person kept
     */
    protected function keptDays(int $userId, CarbonImmutable $since): array
    {
        $fromCommitments = Commitment::query()
            ->where('user_id', $userId)
            ->where('status', CommitmentStatus::Done->value)
            ->whereDate('day', '>=', $since->toDateString())
            ->distinct()
            ->pluck('day');

        $fromPoints = PointEntry::query()
            ->where('user_id', $userId)
            ->whereNull('reverses_id')
            ->where('points', '>', 0)
            ->whereDate('occurred_on', '>=', $since->toDateString())
            ->distinct()
            ->pluck('occurred_on');

        $kept = [];

        foreach ($fromCommitments->concat($fromPoints) as $day) {
            $kept[CarbonImmutable::parse($day)->toDateString()] = true;
        }

        return $kept;
    }

    /**
     * How many already-forgiven days lie within the 30 days that start at the given day.
     *
     * @param  array<int, CarbonImmutable>  $forgivenDates
     */
    protected function forgivenWithin(array $forgivenDates, CarbonImmutable $from): int
    {
        $until = $from->addDays(self::FREEZE_WINDOW_DAYS - 1);

        return count(array_filter(
            $forgivenDates,
            fn (CarbonImmutable $date): bool => $date->greaterThanOrEqualTo($from) && $date->lessThanOrEqualTo($until),
        ));
    }

    /**
     * Forgiveness only bridges two kept days. Forgiven and off days older than the oldest
     * kept day belong to no chain, so they are taken back out.
     *
     * @param  array<string, string>  $states  newest first; changed in place
     * @return int forgiven days that are really inside the chain
     */
    protected function trimTrailingForgiveness(array &$states): int
    {
        $dates = array_keys($states);
        $oldestKept = null;

        foreach ($dates as $date) {
            if ($states[$date] === 'kept') {
                $oldestKept = $date;
            }
        }

        foreach ($dates as $date) {
            if (($oldestKept === null || $date < $oldestKept) && $states[$date] === 'forgiven') {
                $states[$date] = 'missed';
            }
        }

        return count(array_filter($states, fn (string $state): bool => $state === 'forgiven'));
    }

    /**
     * @param  array<string, string>  $states
     * @return array<int, CarbonImmutable>
     */
    protected function datesWithState(array $states, string $wanted): array
    {
        $dates = [];

        foreach ($states as $date => $state) {
            if ($state === $wanted) {
                $dates[] = CarbonImmutable::parse($date, $this->clock->timezone());
            }
        }

        return $dates;
    }

    /**
     * The walk back from today stops where the chain ends, so older days have no state yet.
     * A day the person kept is always shown as kept, whether or not it is still part of the chain.
     *
     * @param  array<string, string>  $states
     * @param  array<string, true>  $kept
     * @param  array<string, true>  $daysOff
     * @return array<int, array{date: string, state: string}> oldest first, ending today
     */
    protected function lastSevenDays(CarbonImmutable $today, array $states, array $kept, array $daysOff): array
    {
        $week = [];

        for ($offset = 6; $offset >= 0; $offset--) {
            $day = $today->subDays($offset);
            $date = $day->toDateString();

            $week[] = [
                'date'  => $date,
                'state' => match (true) {
                    isset($kept[$date])              => 'kept',
                    isset($states[$date])            => $states[$date],
                    $this->isWorkDay($day, $daysOff) => 'missed',
                    default                          => 'off',
                },
            ];
        }

        return $week;
    }
}
