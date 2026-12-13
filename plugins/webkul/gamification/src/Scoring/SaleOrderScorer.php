<?php

namespace Webkul\Gamification\Scoring;

use Webkul\Gamification\Enums\PointRule;
use Webkul\Gamification\Services\Ledger;
use Webkul\Sale\Models\Order;

class SaleOrderScorer
{
    public function __construct(protected Ledger $ledger) {}

    public function confirmed(Order $order): void
    {
        if (! $order->user_id) {
            return;
        }

        $this->ledger->award(PointRule::OrderConfirmed, $order, (int) $order->user_id, [
            'amount'  => $order->getRawOriginal('amount_untaxed'),
            'team_id' => $order->team_id ? (int) $order->team_id : null,
            'label'   => $order->name,
        ]);
    }

    public function undone(Order $order): void
    {
        $this->ledger->reverse(PointRule::OrderConfirmed, $order);
    }
}
