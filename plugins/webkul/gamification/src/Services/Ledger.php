<?php

namespace Webkul\Gamification\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Webkul\Gamification\Enums\PointRule;
use Webkul\Gamification\Models\PointEntry;
use Webkul\Gamification\Settings\GamificationSettings;

/**
 * The only writer of the points ledger. It only ever inserts.
 *
 * No read here takes a lock. Two unique keys keep the ledger right when two requests
 * write at the same moment: an award can be taken back once, and one record holds one
 * award per rule, person and cycle. The request that loses that race is told so by the
 * database and simply stops, so nothing waits on a gap lock and nothing deadlocks.
 */
class Ledger
{
    public const WITHHELD_SELF_RECORDED = 'self_recorded';

    public const WITHHELD_DAILY_CAP = 'daily_cap';

    public const WITHHELD_SHARE_USED = 'share_used';

    /**
     * How often one ledger write is tried again when the database picks it as the victim of a deadlock.
     */
    protected const ATTEMPTS = 3;

    public function __construct(protected Clock $clock, protected Milestones $milestones) {}

    /**
     * Credit one person for one verified outcome. Safe to call twice for the same
     * outcome: while an award for this rule, record and person stands, nothing is added.
     *
     * An outcome that was undone and is done again is not judged a second time: the new
     * award carries the points and the withheld note of the one that was taken back. Only
     * who recorded the proof is read again, for the rules that need a second person.
     *
     * @param  array{amount?: float|string|null, team_id?: int|null, company_id?: int|null, label?: string|null, meta?: array<string, mixed>|null, points?: int|null, points_left?: int|null, is_self_recorded?: bool|null}  $context  points: what this outcome is worth when it is not the rule's full points (an instalment's share); points_left: the most this award may carry; is_self_recorded: whether the credited person recorded the proof themselves
     */
    public function award(PointRule $rule, Model $subject, int $userId, array $context = []): ?PointEntry
    {
        try {
            $entry = DB::transaction(
                fn (): ?PointEntry => $this->write($rule, $subject, $userId, $context),
                self::ATTEMPTS,
            );
        } catch (UniqueConstraintViolationException) {
            return null;
        }

        if ($entry !== null) {
            DB::afterCommit(fn () => rescue(fn () => $this->milestones->afterAward($entry)));
        }

        return $entry;
    }

    /**
     * Take back every standing award of this rule on this record, whoever holds it.
     * The reversal lands on today's date, so past days are never rewritten.
     *
     * @return int how many awards were taken back
     */
    public function reverse(PointRule $rule, Model $subject): int
    {
        $standing = PointEntry::query()
            ->forSubject($rule, $subject)
            ->standing()
            ->get();

        $reversed = 0;

        foreach ($standing as $award) {
            try {
                DB::transaction(fn (): PointEntry => $this->writeReversal($award), self::ATTEMPTS);

                $reversed++;
            } catch (UniqueConstraintViolationException) {
                continue;
            }
        }

        return $reversed;
    }

    /**
     * Whether this person once held an award of this rule on this record that was taken back.
     * A scorer asks this to skip its own checks: such an outcome is given back as it was.
     */
    public function hasEarlierAward(PointRule $rule, Model $subject, int $userId): bool
    {
        return PointEntry::query()
            ->forSubject($rule, $subject)
            ->where('user_id', $userId)
            ->whereNull('reverses_id')
            ->whereHas('reversal')
            ->exists();
    }

    /**
     * @param  array<string, mixed>  $context
     */
    protected function write(PointRule $rule, Model $subject, int $userId, array $context): ?PointEntry
    {
        $earlier = PointEntry::query()
            ->forSubject($rule, $subject)
            ->where('user_id', $userId)
            ->whereNull('reverses_id')
            ->with('reversal')
            ->orderBy('id')
            ->get();

        if ($earlier->contains(fn (PointEntry $award): bool => $award->reversal === null)) {
            return null;
        }

        $today = $this->clock->today()->toDateString();

        [$points, $withheldBecause, $inheritedFrom] = $this->verdict($rule, $userId, $today, $context, $earlier->last());

        $meta = $context['meta'] ?? [];

        if ($withheldBecause !== null) {
            $meta['withheld'] = $withheldBecause;
        }

        if ($inheritedFrom !== null) {
            $meta['inherited_from'] = $inheritedFrom;
        }

        return PointEntry::query()->create([
            'user_id'       => $userId,
            'company_id'    => $context['company_id'] ?? $subject->getAttribute('company_id'),
            'team_id'       => $context['team_id'] ?? null,
            'rule'          => $rule,
            'points'        => $points,
            'amount'        => $context['amount'] ?? null,
            'subject_table' => $subject->getTable(),
            'subject_id'    => $subject->getKey(),
            'subject_label' => $context['label'] ?? null,
            'cycle'         => $earlier->count(),
            'actor_id'      => Auth::id(),
            'occurred_on'   => $today,
            'meta'          => $meta ?: null,
        ]);
    }

    protected function writeReversal(PointEntry $award): PointEntry
    {
        return PointEntry::query()->create([
            'user_id'       => $award->user_id,
            'company_id'    => $award->company_id,
            'team_id'       => $award->team_id,
            'rule'          => $award->rule,
            'points'        => -$award->points,
            'amount'        => $this->negate($award->getRawOriginal('amount')),
            'subject_table' => $award->subject_table,
            'subject_id'    => $award->subject_id,
            'subject_label' => $award->subject_label,
            'reverses_id'   => $award->getKey(),
            'actor_id'      => Auth::id(),
            'occurred_on'   => $this->clock->today()->toDateString(),
        ]);
    }

    /**
     * Flip the sign on the stored decimal text, so no float rounding touches money.
     */
    protected function negate(?string $amount): ?string
    {
        if ($amount === null) {
            return null;
        }

        return str_starts_with($amount, '-') ? substr($amount, 1) : '-'.$amount;
    }

    /**
     * Points for one award, why they were withheld when they are zero, and the earlier
     * award the verdict was taken from, if any. The row is always written, so the outcome
     * is on record even when it does not score.
     *
     * Asked in this order:
     * 1. A rule that needs a second person, with proof the credited person recorded
     *    themselves, scores nothing. This is read from the record as it is now, every time.
     * 2. An outcome that was awarded before and taken back gets its earlier verdict again
     *    (never more than what is left of a shared budget). Two earlier verdicts are not
     *    carried over, because they describe other records that may have changed since:
     *    "recorded by you" when the scorer has read the proof again, and "share used".
     * 3. Anything else is judged now: the share it is worth, then the daily cap.
     *
     * @param  array<string, mixed>  $context
     * @return array{0: int, 1: string|null, 2: int|null}
     */
    protected function verdict(PointRule $rule, int $userId, string $day, array $context, ?PointEntry $previous): array
    {
        $settings = settings(GamificationSettings::class);
        $isSelfRecorded = $context['is_self_recorded'] ?? null;
        $pointsLeft = isset($context['points_left']) ? max(0, (int) $context['points_left']) : null;

        if ($isSelfRecorded === true && $this->mustBeSecondPerson($rule, $settings)) {
            return [0, self::WITHHELD_SELF_RECORDED, null];
        }

        $previousVerdict = $previous?->meta['withheld'] ?? null;

        $isJudgedAgain = $previousVerdict === self::WITHHELD_SHARE_USED
            || ($previousVerdict === self::WITHHELD_SELF_RECORDED && $isSelfRecorded !== null);

        if ($previous !== null && ! $isJudgedAgain) {
            $points = $pointsLeft === null ? (int) $previous->points : min((int) $previous->points, $pointsLeft);

            return [$points, $previousVerdict, (int) $previous->getKey()];
        }

        $rulePoints = (int) $settings->{$rule->pointsSetting()};
        $points = isset($context['points']) ? max(0, (int) $context['points']) : $rulePoints;

        if ($pointsLeft !== null && $points > $pointsLeft) {
            $points = $pointsLeft;
        }

        if ($points === 0 && $rulePoints > 0 && $pointsLeft === 0) {
            return [0, self::WITHHELD_SHARE_USED, null];
        }

        $capSetting = $rule->dailyCapSetting();

        if ($capSetting !== null && $this->recordsScoredOn($rule, $userId, $day) >= (int) $settings->{$capSetting}) {
            return [0, self::WITHHELD_DAILY_CAP, null];
        }

        return [$points, null, null];
    }

    /**
     * Whether the rule's second-person check is in force. The check on money can be switched
     * off in the settings; a rule with no switch always needs its second person.
     */
    protected function mustBeSecondPerson(PointRule $rule, GamificationSettings $settings): bool
    {
        if (! $rule->needsSecondPerson()) {
            return false;
        }

        $switch = $rule->secondPersonSwitch();

        return $switch === null || (bool) $settings->{$switch};
    }

    /**
     * How many different records were judged worth points for this person and rule on this
     * day, whether or not the award still stands. A record that is reopened keeps its place
     * under the daily cap, so reopening one cannot free a place for another. An award that
     * only gives earlier points back takes no place: it had its place on its first day.
     */
    protected function recordsScoredOn(PointRule $rule, int $userId, string $day): int
    {
        /** @var Collection<int, PointEntry> $scored */
        $scored = PointEntry::query()
            ->where('user_id', $userId)
            ->where('rule', $rule->value)
            ->whereDate('occurred_on', $day)
            ->where('points', '>', 0)
            ->whereNull('reverses_id')
            ->get(['id', 'subject_table', 'subject_id', 'meta']);

        return $scored
            ->reject(fn (PointEntry $entry): bool => isset($entry->meta['inherited_from']))
            ->unique(fn (PointEntry $entry): string => $entry->subject_table.'#'.$entry->subject_id)
            ->count();
    }
}
