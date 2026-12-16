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
     * Whether a customer invoice of this order is posted and still asks for money. An
     * invoice for nothing is no proof of a sale, and neither is one that posted credit
     * notes have taken back in full.
     */
    public function hasPostedInvoice(Order $order): bool
    {
        $invoiceIds = $this->invoiceIdsOf($order);

        if ($invoiceIds === []) {
            return false;
        }

        $table = (new Move)->getTable();

        return Move::query()
            ->withoutGlobalScopes()
            ->whereIn('id', $invoiceIds)
            ->where('move_type', MoveType::OUT_INVOICE->value)
            ->where('state', MoveState::POSTED->value)
            ->where('amount_total', '>', 0)
            ->whereRaw(
                "{$table}.amount_total > COALESCE((SELECT ABS(SUM(credit_notes.amount_total)) FROM {$table} AS credit_notes WHERE credit_notes.reversed_entry_id = {$table}.id AND credit_notes.move_type = ? AND credit_notes.state = ?), 0) + 0.005",
                [MoveType::OUT_REFUND->value, MoveState::POSTED->value],
            )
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
