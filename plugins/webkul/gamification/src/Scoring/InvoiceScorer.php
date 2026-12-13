<?php

namespace Webkul\Gamification\Scoring;

use Webkul\Account\Enums\MoveState;
use Webkul\Account\Enums\MoveType;
use Webkul\Account\Enums\PaymentState;
use Webkul\Account\Models\Move;
use Webkul\Gamification\Enums\PointRule;
use Webkul\Gamification\Services\Ledger;
use Webkul\PluginManager\Package;
use Webkul\Sale\Models\Order;

/**
 * A customer invoice that is posted and fully paid scores for its salesperson.
 * The moment it stops being both (reset to draft, cancelled, payment undone) the points go back.
 */
class InvoiceScorer
{
    public function __construct(protected Ledger $ledger) {}

    public function sync(Move $move): void
    {
        if ($move->move_type !== MoveType::OUT_INVOICE) {
            return;
        }

        $isPaid = $move->state === MoveState::POSTED
            && $move->payment_state === PaymentState::PAID;

        if (! $isPaid) {
            $this->ledger->reverse(PointRule::InvoicePaid, $move);

            return;
        }

        [$userId, $teamId] = $this->salesperson($move);

        if ($userId === null) {
            return;
        }

        $this->ledger->award(PointRule::InvoicePaid, $move, $userId, [
            'amount'  => ltrim((string) $move->getRawOriginal('amount_untaxed_signed'), '-') ?: null,
            'team_id' => $teamId,
            'label'   => $move->name,
        ]);
    }

    /**
     * The salesperson of the sales order behind the invoice, else the invoice's own salesperson.
     *
     * @return array{0: int|null, 1: int|null} user id and sales team id
     */
    protected function salesperson(Move $move): array
    {
        if (Package::isPluginInstalled('sales') && class_exists(Order::class)) {
            $order = Order::query()
                ->withoutGlobalScopes()
                ->whereIn('id', fn ($query) => $query
                    ->select('order_id')
                    ->from('sales_order_invoices')
                    ->where('move_id', $move->getKey()))
                ->orderBy('id')
                ->first(['id', 'user_id', 'team_id']);

            if ($order?->user_id) {
                return [(int) $order->user_id, $order->team_id ? (int) $order->team_id : null];
            }
        }

        return [$move->invoice_user_id ? (int) $move->invoice_user_id : null, null];
    }
}
