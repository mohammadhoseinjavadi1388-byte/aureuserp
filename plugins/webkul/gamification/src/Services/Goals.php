<?php

namespace Webkul\Gamification\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Webkul\Gamification\Enums\GoalMetric;
use Webkul\Gamification\Enums\PointRule;
use Webkul\Gamification\Models\Goal;
use Webkul\Gamification\Models\PointEntry;
use Webkul\PluginManager\Package;
use Webkul\Sale\Models\Team;
use Webkul\Security\Models\User;
use Webkul\Support\Models\Scopes\CompanyScope;
use Webkul\Support\Services\CompanyContext;

/**
 * The one shared goal a person works toward with their team.
 * Progress is read from the ledger only, so it shows the whole team's result
 * even to a person whose own view of invoices is limited to their own records.
 */
class Goals
{
    /**
     * With fewer people than this credited in a goal, the total and one's own part
     * give away a colleague's exact number, so only the percentage may be shown.
     */
    public const SMALLEST_GROUP_FOR_NUMBERS = 3;

    public function __construct(protected Clock $clock) {}

    /**
     * The goal running today for the person: one for a sales team they belong to or lead,
     * else the one for the whole company. Every goal belongs to one company, and only goals
     * of the person's companies (see companyIdsOf()) are looked at; the company the person
     * is working in comes first.
     */
    public function currentFor(int $userId): ?Goal
    {
        $companyIds = $this->companyIdsOf($userId);

        if ($companyIds === []) {
            return null;
        }

        $running = Goal::query()
            ->withoutGlobalScopes()
            ->runningOn($this->clock->today()->toDateString())
            ->whereIn('company_id', $companyIds)
            ->get();

        $teamIds = $this->teamIdsOf($userId);

        return $this->firstInOrder($running->whereIn('team_id', $teamIds), $companyIds)
            ?? $this->firstInOrder($running->whereNull('team_id'), $companyIds);
    }

    /**
     * The companies a person's goal is read for. This is the one place that decides it.
     *
     * For the person who is signed in these are the companies switched on in the company
     * switcher, the current one first: the same companies whose records the ERP shows them,
     * and the company a goal is stamped with when they create one. For anybody else it is
     * what a fresh sign-in would give them: their default company.
     *
     * @return array<int, int>
     */
    public function companyIdsOf(int $userId): array
    {
        $context = app(CompanyContext::class);

        if ((int) $context->internalUser()?->getKey() === $userId) {
            $ids = $context->activeIds() ?: [$context->defaultId()];

            return array_values(array_filter(array_map('intval', $ids)));
        }

        $user = User::query()->find($userId);

        if ($user === null) {
            return [];
        }

        $allowed = $user->allowedCompanies()->pluck('companies.id')->map(fn ($id): int => (int) $id)->all();
        $default = (int) $user->default_company_id;

        if ($default > 0 && ($allowed === [] || in_array($default, $allowed, true))) {
            return [$default];
        }

        return array_slice($allowed, 0, 1);
    }

    /**
     * The goal's number so far against its target, without the share and group details:
     * one ledger query, for lists that show many goals at once.
     *
     * @return array{value: float, target: float, percent: int}
     */
    public function summary(Goal $goal): array
    {
        $value = $this->measure($goal);
        $target = (float) $goal->target;

        return [
            'value'   => $value,
            'target'  => $target,
            'percent' => $target > 0 ? (int) min(100, floor($value * 100 / $target)) : 0,
        ];
    }

    /**
     * @return array{value: float, target: float, percent: int, expected_percent: int, days_left: int, is_reached: bool, my_share: float, population: int, is_small_group: bool}
     */
    public function progress(Goal $goal, ?int $userId = null): array
    {
        ['value' => $value, 'target' => $target, 'percent' => $percent] = $this->summary($goal);
        $population = $this->population($goal);

        $today = $this->clock->today();
        $start = CarbonImmutable::parse($goal->starts_on->toDateString(), $this->clock->timezone());
        $end = CarbonImmutable::parse($goal->ends_on->toDateString(), $this->clock->timezone());

        $length = max(1, (int) $start->diffInDays($end) + 1);
        $elapsed = min($length, max(0, (int) $start->diffInDays($today) + 1));

        return [
            'value'            => $value,
            'target'           => $target,
            'percent'          => $percent,
            'expected_percent' => (int) floor($elapsed * 100 / $length),
            'days_left'        => max(0, (int) $today->diffInDays($end)),
            'is_reached'       => $target > 0 && $value >= $target,
            'my_share'         => $userId ? $this->measure($goal, $userId) : 0.0,
            'population'       => $population,
            'is_small_group'   => $population < self::SMALLEST_GROUP_FOR_NUMBERS,
        ];
    }

    /**
     * The goal's number so far, for the whole team or for one person's part of it.
     *
     * Only awards that still stand are counted, each on the day it was written. An award
     * that is taken back leaves the goal it was counted in, whenever that happens, so a
     * goal never starts below zero and a result cannot be lent to a goal for its last day.
     * This also holds for a routine correction made after a goal has closed: the closed
     * goal loses the award, and the award given again lands in the goal of its new day.
     * A payment the credited person recorded for themselves is left out as well.
     * The number is never below zero.
     */
    public function measure(Goal $goal, ?int $userId = null): float
    {
        $entries = $this->countedEntries($goal)
            ->when($userId, fn (Builder $query) => $query->where('user_id', $userId));

        $value = match ($goal->metric) {
            GoalMetric::Points            => (float) $entries->sum('points'),
            GoalMetric::PaidInvoiceAmount => (float) $entries->sum('amount'),
            GoalMetric::PaidInvoiceCount  => (float) $entries->count(),
        };

        return max(0.0, $value);
    }

    /**
     * How many people have a part greater than zero in the goal so far. While this is below
     * SMALLEST_GROUP_FOR_NUMBERS, the total minus one's own part is a colleague's exact number.
     *
     * The people are read from the rows the goal counts, not from the team's member list:
     * a row carries the team of its order or lead, whoever is listed as a member.
     */
    public function population(Goal $goal): int
    {
        $part = match ($goal->metric) {
            GoalMetric::Points            => 'sum(points)',
            GoalMetric::PaidInvoiceAmount => 'sum(amount)',
            GoalMetric::PaidInvoiceCount  => 'count(*)',
        };

        return $this->countedEntries($goal)
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw($part.' > 0')
            ->pluck('user_id')
            ->count();
    }

    /**
     * The sales teams the person belongs to or leads. The company of a team is not looked at
     * here: currentFor() keeps only goals of the person's companies.
     *
     * @return array<int, int>
     */
    public function teamIdsOf(int $userId): array
    {
        if (! Package::isPluginInstalled('sales')) {
            return [];
        }

        return Team::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->where(fn (Builder $query) => $query
                ->where('user_id', $userId)
                ->orWhereHas('members', fn (Builder $members) => $members->whereKey($userId)))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * The ledger rows a goal counts: standing awards written inside its days, for its team
     * or else its company, without the rows withheld as recorded by the credited person.
     *
     * A withheld row is told by its note, not by its points: a rule's points may be set to 0,
     * and its results still count toward a goal. Reversal rows are never counted: taking an
     * award back takes it out of the goal it was counted in.
     */
    protected function countedEntries(Goal $goal): Builder
    {
        $entries = PointEntry::query()
            ->standing()
            ->whereDate('occurred_on', '>=', $goal->starts_on->toDateString())
            ->whereDate('occurred_on', '<=', $goal->ends_on->toDateString())
            ->where(fn (Builder $query) => $query
                ->whereNull('meta->withheld')
                ->orWhere('meta->withheld', '!=', Ledger::WITHHELD_SELF_RECORDED));

        $goal->team_id
            ? $entries->where('team_id', $goal->team_id)
            : $entries->where('company_id', $goal->company_id);

        return match ($goal->metric) {
            GoalMetric::Points            => $entries,
            GoalMetric::PaidInvoiceAmount,
            GoalMetric::PaidInvoiceCount  => $entries->where('rule', PointRule::InvoicePaid->value),
        };
    }

    /**
     * @param  Collection<int, Goal>  $goals
     * @param  array<int, int>  $companyIds  the person's companies, the current one first
     */
    protected function firstInOrder(Collection $goals, array $companyIds): ?Goal
    {
        $rank = array_flip($companyIds);

        return $goals
            ->sortBy([
                fn (Goal $a, Goal $b): int => ($rank[$a->company_id] ?? PHP_INT_MAX) <=> ($rank[$b->company_id] ?? PHP_INT_MAX),
                fn (Goal $a, Goal $b): int => $a->ends_on <=> $b->ends_on,
                fn (Goal $a, Goal $b): int => $a->getKey() <=> $b->getKey(),
            ])
            ->first();
    }
}
