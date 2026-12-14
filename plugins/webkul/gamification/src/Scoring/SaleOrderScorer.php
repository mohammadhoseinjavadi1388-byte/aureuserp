<?php

namespace Webkul\Gamification\Scoring;

use Webkul\Account\Enums\MoveType;
use Webkul\Account\Models\Move;
use Webkul\Crm\Models\Lead;
use Webkul\Gamification\Enums\PointRule;
use Webkul\Gamification\Models\PointEntry;
use Webkul\Gamification\Services\Ledger;
use Webkul\PluginManager\Package;
use Webkul\Sale\Enums\OrderState;
use Webkul\Sale\Models\Order;

/**
 * Pressing Confirm on a sales order proves nothing: the salesperson can do it alone, as
 * often as they like. So the order scores for its salesperson when its first customer
 * invoice (one that asks for money) is posted by a logged-in person other than the
 * salesperson. An invoice that is not linked to an order gives no order points. The
 * points stand while the order is confirmed and at least one of its customer invoices is
 * posted, and go back when that stops.
 *
 * When the salesperson posts that first invoice themselves the order is written down
 * with no points, and it stays that way until the invoice is taken back and posted again.
 *
 * An opportunity linked to the order scores only through this award, so the opportunity
 * is looked at again every time the order is.
 */
class SaleOrderScorer
{
    public function __construct(protected Ledger $ledger, protected OrderInvoices $links) {}

    /**
     * A customer invoice was posted, reset to draft or cancelled.
     *
     * @param  int|null  $postedById  who was logged in when the invoice was posted; null when it was not posted just now
     */
    public function invoiceChanged(Move $invoice, ?int $postedById): void
    {
        if ($invoice->move_type !== MoveType::OUT_INVOICE) {
            return;
        }

        $order = $this->links->orderOf($invoice);

        if ($order !== null) {
            $this->sync($order, $postedById);
        }
    }

    /**
     * Make the ledger agree with the order as it is now.
     *
     * Without a poster (the order itself changed, no invoice was posted just now) nothing
     * new can be earned: only an award this order held before is given back as it was.
     *
     * @param  int|null  $postedById  who posted an invoice of this order just now, if anyone
     */
    public function sync(Order $order, ?int $postedById = null): void
    {
        $this->syncAward($order, $postedById);

        rescue(fn () => $this->syncOpportunity($order));
    }

    /**
     * @param  int|null  $postedById  who posted an invoice of this order just now, if anyone
     */
    protected function syncAward(Order $order, ?int $postedById): void
    {
        if (! $this->isInvoicedOrder($order)) {
            $this->ledger->reverse(PointRule::OrderConfirmed, $order);

            return;
        }

        if (! $order->user_id || $this->hasStandingAward($order)) {
            return;
        }

        $userId = (int) $order->user_id;

        if ($postedById === null && ! $this->ledger->hasEarlierAward(PointRule::OrderConfirmed, $order, $userId)) {
            return;
        }

        $this->ledger->award(PointRule::OrderConfirmed, $order, $userId, [
            'amount'           => $order->getRawOriginal('amount_untaxed'),
            'team_id'          => $order->team_id ? (int) $order->team_id : null,
            'label'            => $order->name,
            'is_self_recorded' => $postedById === null ? null : $postedById === $userId,
        ]);
    }

    /**
     * The opportunity this order was made from follows the order's award both ways.
     */
    protected function syncOpportunity(Order $order): void
    {
        $leadId = (int) $order->getAttribute('opportunity_id');

        if ($leadId === 0 || ! Package::isPluginInstalled('crm')) {
            return;
        }

        $lead = Lead::query()->withoutGlobalScopes()->find($leadId);

        if ($lead !== null) {
            app(OpportunityScorer::class)->sync($lead);
        }
    }

    protected function isInvoicedOrder(Order $order): bool
    {
        return ! $order->trashed()
            && $order->state === OrderState::SALE
            && $this->links->hasPostedInvoice($order);
    }

    /**
     * One order holds one award, whoever its salesperson is today.
     */
    protected function hasStandingAward(Order $order): bool
    {
        return PointEntry::query()
            ->forSubject(PointRule::OrderConfirmed, $order)
            ->standing()
            ->exists();
    }
}
