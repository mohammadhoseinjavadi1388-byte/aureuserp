<?php

namespace Webkul\Accounting\Support;

use Illuminate\Database\Eloquent\Builder;
use Webkul\Account\Enums\MoveState;
use Webkul\Account\Enums\PaymentState;

/**
 * The rules that decide which posted invoices and bills still have money due.
 *
 * The accounting overview cards and the invoice and bill lists they link to share these
 * rules, so a card and its list always count the same documents.
 */
class OpenDocuments
{
    /**
     * Posted documents with money still due, as the «unpaid» list shows them.
     */
    public static function unpaid(Builder $query): Builder
    {
        return $query
            ->where('state', MoveState::POSTED)
            ->where('amount_residual', '>', 0)
            ->whereNotIn('payment_state', [PaymentState::PAID, PaymentState::IN_PAYMENT]);
    }

    /**
     * Posted documents that are not paid or only partly paid, as the «to pay» list shows them.
     */
    public static function toPay(Builder $query): Builder
    {
        return $query
            ->where('state', MoveState::POSTED)
            ->whereIn('payment_state', [PaymentState::NOT_PAID, PaymentState::PARTIAL]);
    }

    /**
     * Posted documents past their due date with money still due, whether unpaid or partly paid.
     */
    public static function overdue(Builder $query): Builder
    {
        return static::toPay($query)
            ->where('amount_residual', '>', 0)
            ->where('invoice_date_due', '<', today());
    }
}
