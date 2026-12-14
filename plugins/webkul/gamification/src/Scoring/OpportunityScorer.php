<?php

namespace Webkul\Gamification\Scoring;

use Webkul\Crm\Models\Lead;
use Webkul\Crm\Models\Stage;
use Webkul\Gamification\Enums\PointRule;
use Webkul\Gamification\Models\PointEntry;
use Webkul\Gamification\Services\Ledger;
use Webkul\PluginManager\Package;
use Webkul\Sale\Enums\OrderState;
use Webkul\Sale\Models\Order;

/**
 * "Won" is a stage a salesperson sets by hand, and a salesperson can confirm a quotation
 * alone, so neither proves a sale. An opportunity scores only while it sits in a won stage
 * and a sales order linked to it holds a standing sales order award with points for the
 * same person: that award already needed someone else to post the order's first invoice
 * for money. The opportunity award follows that order award both ways.
 *
 * One opportunity holds one award, whoever its salesperson is today. It scores little and
 * is capped per day; the money only counts toward a team goal once an invoice is paid.
 */
class OpportunityScorer
{
    public function __construct(protected Ledger $ledger) {}

    /**
     * Make the ledger agree with the opportunity as it is now: award when it is won through
     * an order that scored, take the award back when it is not.
     *
     * An award that stands is kept while it is still earned by the person who holds it, so
     * handing the opportunity to another salesperson neither moves the award nor adds a
     * second one. Once it is taken back, the salesperson of today is judged.
     */
    public function sync(Lead $lead): void
    {
        $holderId = $this->standingHolder($lead);

        if ($holderId !== null) {
            if ($this->isWonThroughScoredOrder($lead, $holderId)) {
                return;
            }

            $this->ledger->reverse(PointRule::OpportunityWon, $lead);
        }

        $this->awardWhenEarned($lead);
    }

    /**
     * An opportunity that was entered straight into a won stage. Nothing can stand for a
     * record this new, so there is nothing to take back: only the award is looked at.
     */
    public function created(Lead $lead): void
    {
        $this->awardWhenEarned($lead);
    }

    /**
     * Award today's salesperson when nothing stands on the opportunity and it is won through
     * an order that scored for them.
     */
    protected function awardWhenEarned(Lead $lead): void
    {
        $userId = $this->salespersonOf($lead);

        if ($userId === null || $this->standingHolder($lead) !== null || ! $this->isWonThroughScoredOrder($lead, $userId)) {
            return;
        }

        $this->ledger->award(PointRule::OpportunityWon, $lead, $userId, [
            'amount'  => $lead->getRawOriginal('expected_revenue'),
            'team_id' => $lead->team_id ? (int) $lead->team_id : null,
            'label'   => $lead->name,
        ]);
    }

    /**
     * Who holds the opportunity's standing award, if anyone. One opportunity holds one award.
     */
    protected function standingHolder(Lead $lead): ?int
    {
        $userId = PointEntry::query()
            ->forSubject(PointRule::OpportunityWon, $lead)
            ->standing()
            ->orderBy('id')
            ->value('user_id');

        return $userId === null ? null : (int) $userId;
    }

    protected function salespersonOf(Lead $lead): ?int
    {
        return $lead->user_id ? (int) $lead->user_id : null;
    }

    /**
     * Whether the opportunity is in a won stage and one of its confirmed, not deleted sales
     * orders holds a standing sales order award with points for this person.
     */
    protected function isWonThroughScoredOrder(Lead $lead, int $userId): bool
    {
        if ($lead->trashed() || ! $lead->stage_id || ! Package::isPluginInstalled('sales')) {
            return false;
        }

        if (! Stage::query()->whereKey($lead->stage_id)->where('is_won', true)->exists()) {
            return false;
        }

        $orders = new Order;

        return PointEntry::query()
            ->standing()
            ->where('rule', PointRule::OrderConfirmed->value)
            ->where('subject_table', $orders->getTable())
            ->where('user_id', $userId)
            ->where('points', '>', 0)
            ->whereIn('subject_id', Order::query()
                ->withoutGlobalScopes()
                ->select($orders->getKeyName())
                ->whereNull($orders->getDeletedAtColumn())
                ->where('opportunity_id', $lead->getKey())
                ->where('state', OrderState::SALE->value))
            ->exists();
    }
}
