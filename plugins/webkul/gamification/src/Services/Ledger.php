<?php

namespace Webkul\Gamification\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Webkul\Gamification\Enums\PointRule;
use Webkul\Gamification\Models\PointEntry;
use Webkul\Gamification\Settings\GamificationSettings;

class Ledger
{
    public const WITHHELD_SELF_RECORDED = 'self_recorded';

    public const WITHHELD_DAILY_CAP = 'daily_cap';

    public function __construct(protected Clock $clock, protected Milestones $milestones) {}

    /**
     * Credit one person for one verified outcome. Safe to call twice for the same
     * outcome: while an award for this rule, record and person stands, nothing is added.
     *
     * @param  array{amount?: float|string|null, team_id?: int|null, company_id?: int|null, label?: string|null, meta?: array<string, mixed>|null}  $context
     */
    public function award(PointRule $rule, Model $subject, int $userId, array $context = []): ?PointEntry
    {
        $entry = DB::transaction(function () use ($rule, $subject, $userId, $context): ?PointEntry {
            $alreadyStanding = PointEntry::query()
                ->forSubject($rule, $subject)
                ->where('user_id', $userId)
                ->standing()
                ->lockForUpdate()
                ->exists();

            if ($alreadyStanding) {
                return null;
            }

            $today = $this->clock->today();

            [$points, $withheldBecause] = $this->pointsFor($rule, $userId, $today->toDateString());

            $meta = $context['meta'] ?? [];

            if ($withheldBecause !== null) {
                $meta['withheld'] = $withheldBecause;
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
                'actor_id'      => Auth::id(),
                'occurred_on'   => $today->toDateString(),
                'meta'          => $meta ?: null,
            ]);
        });

        if ($entry !== null) {
            $this->milestones->afterAward($entry);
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
        return DB::transaction(function () use ($rule, $subject): int {
            $standing = PointEntry::query()
                ->forSubject($rule, $subject)
                ->standing()
                ->lockForUpdate()
                ->get();

            foreach ($standing as $award) {
                PointEntry::query()->create([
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

            return $standing->count();
        });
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
     * Points for one award, and why they were withheld when they are zero.
     * The row is always written, so the outcome is on record even when it does not score:
     * a money outcome the person recorded for themselves, or a capped rule past its daily cap.
     *
     * @return array{0: int, 1: string|null}
     */
    protected function pointsFor(PointRule $rule, int $userId, string $day): array
    {
        $settings = settings(GamificationSettings::class);
        $points = (int) $settings->{$rule->pointsSetting()};

        if ($settings->two_person_rule && $rule->needsSecondPerson() && (int) Auth::id() === $userId) {
            return [0, self::WITHHELD_SELF_RECORDED];
        }

        $capSetting = $rule->dailyCapSetting();

        if ($capSetting === null) {
            return [$points, null];
        }

        $scoredToday = PointEntry::query()
            ->where('user_id', $userId)
            ->where('rule', $rule->value)
            ->whereDate('occurred_on', $day)
            ->where('points', '>', 0)
            ->standing()
            ->count();

        return $scoredToday >= (int) $settings->{$capSetting}
            ? [0, self::WITHHELD_DAILY_CAP]
            : [$points, null];
    }
}
