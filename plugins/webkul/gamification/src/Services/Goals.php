<?php

namespace Webkul\Gamification\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Webkul\Gamification\Enums\GoalMetric;
use Webkul\Gamification\Enums\PointRule;
use Webkul\Gamification\Models\Goal;
use Webkul\Gamification\Models\PointEntry;
use Webkul\PluginManager\Package;

/**
 * The one shared goal a person works toward with their team.
 * Progress is read from the ledger only, so it shows the whole team's result
 * even to a person whose own view of invoices is limited to their own records.
 */
class Goals
{
    public function __construct(protected Clock $clock) {}

    /**
     * The goal running today for one of the person's sales teams, else the one for their company,
     * else the one set for everybody.
     */
    public function currentFor(int $userId, ?int $companyId = null): ?Goal
    {
        $today = $this->clock->today()->toDateString();
        $teamIds = $this->teamIdsOf($userId);

        if ($teamIds !== []) {
            $teamGoal = Goal::query()
                ->runningOn($today)
                ->whereIn('team_id', $teamIds)
                ->orderBy('ends_on')
                ->first();

            if ($teamGoal) {
                return $teamGoal;
            }
        }

        return Goal::query()
            ->runningOn($today)
            ->whereNull('team_id')
            ->where(fn (Builder $query) => $query->whereNull('company_id')->orWhere('company_id', $companyId))
            ->orderByRaw('company_id is null')
            ->orderBy('ends_on')
            ->first();
    }

    /**
     * @return array{value: float, target: float, percent: int, expected_percent: int, days_left: int, is_reached: bool, my_share: float}
     */
    public function progress(Goal $goal, ?int $userId = null): array
    {
        $value = $this->measure($goal);
        $target = (float) $goal->target;

        $today = $this->clock->today();
        $start = CarbonImmutable::parse($goal->starts_on->toDateString(), $this->clock->timezone());
        $end = CarbonImmutable::parse($goal->ends_on->toDateString(), $this->clock->timezone());

        $length = max(1, (int) $start->diffInDays($end) + 1);
        $elapsed = min($length, max(0, (int) $start->diffInDays($today) + 1));

        return [
            'value'            => $value,
            'target'           => $target,
            'percent'          => $target > 0 ? (int) min(100, floor(max(0, $value) * 100 / $target)) : 0,
            'expected_percent' => (int) floor($elapsed * 100 / $length),
            'days_left'        => max(0, (int) $today->diffInDays($end)),
            'is_reached'       => $target > 0 && $value >= $target,
            'my_share'         => $userId ? $this->measure($goal, $userId) : 0.0,
        ];
    }

    /**
     * The goal's number so far, for the whole team or for one person's part of it.
     */
    public function measure(Goal $goal, ?int $userId = null): float
    {
        $entries = PointEntry::query()
            ->whereDate('occurred_on', '>=', $goal->starts_on->toDateString())
            ->whereDate('occurred_on', '<=', $goal->ends_on->toDateString())
            ->when($goal->team_id, fn (Builder $query) => $query->where('team_id', $goal->team_id))
            ->when(! $goal->team_id && $goal->company_id, fn (Builder $query) => $query->where('company_id', $goal->company_id))
            ->when($userId, fn (Builder $query) => $query->where('user_id', $userId));

        return match ($goal->metric) {
            GoalMetric::Points            => (float) $entries->sum('points'),
            GoalMetric::PaidInvoiceAmount => (float) $entries->where('rule', PointRule::InvoicePaid->value)->sum('amount'),
            GoalMetric::PaidInvoiceCount  => (float) $entries->where('rule', PointRule::InvoicePaid->value)->sum(DB::raw('case when reverses_id is null then 1 else -1 end')),
        };
    }

    /**
     * @return array<int, int>
     */
    public function teamIdsOf(int $userId): array
    {
        if (! Package::isPluginInstalled('sales')) {
            return [];
        }

        return DB::table('sales_team_members')
            ->where('user_id', $userId)
            ->pluck('team_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }
}
