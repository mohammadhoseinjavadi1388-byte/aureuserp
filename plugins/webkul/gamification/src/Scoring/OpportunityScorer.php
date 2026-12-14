<?php

namespace Webkul\Gamification\Scoring;

use Webkul\Crm\Models\Lead;
use Webkul\Crm\Models\Stage;
use Webkul\Gamification\Enums\PointRule;
use Webkul\Gamification\Services\Ledger;
use Webkul\PluginManager\Package;
use Webkul\Sale\Enums\OrderState;
use Webkul\Sale\Models\Order;

/**
 * "Won" is a stage a salesperson sets by hand, so on its own it proves nothing. An
 * opportunity scores for its salesperson only while it sits in a won stage and a
 * confirmed sales order is linked to it. It scores little and is capped per day;
 * the money only counts toward a team goal once an invoice is paid.
 */
class OpportunityScorer
{
    public function __construct(protected Ledger $ledger) {}

    /**
     * Make the ledger agree with the opportunity as it is now: award when it is won with
     * a confirmed order, take the award back when it is not.
     */
    public function sync(Lead $lead): void
    {
        if (! $this->isWonWithOrder($lead)) {
            $this->ledger->reverse(PointRule::OpportunityWon, $lead);

            return;
        }

        $this->award($lead);
    }

    /**
     * An opportunity that was entered straight into a won stage. Nothing can stand for a
     * record this new, so there is nothing to take back: only the award is looked at.
     */
    public function created(Lead $lead): void
    {
        if ($this->isWonWithOrder($lead)) {
            $this->award($lead);
        }
    }

    protected function award(Lead $lead): void
    {
        if (! $lead->user_id) {
            return;
        }

        $this->ledger->award(PointRule::OpportunityWon, $lead, (int) $lead->user_id, [
            'amount'  => $lead->getRawOriginal('expected_revenue'),
            'team_id' => $lead->team_id ? (int) $lead->team_id : null,
            'label'   => $lead->name,
        ]);
    }

    protected function isWonWithOrder(Lead $lead): bool
    {
        if ($lead->trashed() || ! $lead->stage_id) {
            return false;
        }

        if (! Stage::query()->whereKey($lead->stage_id)->where('is_won', true)->exists()) {
            return false;
        }

        return Package::isPluginInstalled('sales')
            && Order::query()
                ->withoutGlobalScopes()
                ->whereNull('deleted_at')
                ->where('opportunity_id', $lead->getKey())
                ->where('state', OrderState::SALE->value)
                ->exists();
    }
}
