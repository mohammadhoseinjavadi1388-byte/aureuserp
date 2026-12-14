<?php

namespace Webkul\Gamification\Scoring;

use Webkul\Account\Enums\MoveState;
use Webkul\Account\Enums\MoveType;
use Webkul\Account\Models\Move;
use Webkul\Gamification\Enums\PointRule;
use Webkul\Gamification\Models\PointEntry;
use Webkul\PluginManager\Package;
use Webkul\Sale\Models\Order;

/**
 * The link between a sales order and its customer invoices, read without the viewer's
 * record filters: who is logged in must not change what the game sees.
 */
class OrderInvoices
{
    /**
     * The sales order behind an invoice. An invoice made for several orders counts for the first of them.
     */
    public function orderOf(Move $invoice): ?Order
    {
        if (! Package::isPluginInstalled('sales')) {
            return null;
        }

        return Order::query()
            ->withoutGlobalScopes()
            ->whereIn('id', fn ($query) => $query
                ->select('order_id')
                ->from('sales_order_invoices')
                ->where('move_id', $invoice->getKey()))
            ->orderBy('id')
            ->first();
    }

    /**
     * @return array<int, int>
     */
    public function invoiceIdsOf(Order $order): array
    {
        return $order->accountMoves()
            ->newPivotQuery()
            ->pluck('move_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * Whether a customer invoice of this order is posted and asks for money. An invoice
     * for nothing is no proof of a sale, so it does not count.
     */
    public function hasPostedInvoice(Order $order): bool
    {
        $invoiceIds = $this->invoiceIdsOf($order);

        return $invoiceIds !== []
            && Move::query()
                ->withoutGlobalScopes()
                ->whereIn('id', $invoiceIds)
                ->where('move_type', MoveType::OUT_INVOICE->value)
                ->where('state', MoveState::POSTED->value)
                ->where('amount_total', '>', 0)
                ->exists();
    }

    /**
     * Points of one rule that stand on the other invoices of the same order.
     */
    public function pointsOnOtherInvoices(PointRule $rule, Order $order, Move $invoice): int
    {
        $otherIds = array_values(array_diff($this->invoiceIdsOf($order), [(int) $invoice->getKey()]));

        if ($otherIds === []) {
            return 0;
        }

        return (int) PointEntry::query()
            ->standing()
            ->where('rule', $rule->value)
            ->where('subject_table', $invoice->getTable())
            ->whereIn('subject_id', $otherIds)
            ->sum('points');
    }
}
