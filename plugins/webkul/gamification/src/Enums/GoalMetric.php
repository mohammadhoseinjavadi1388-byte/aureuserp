<?php

namespace Webkul\Gamification\Enums;

use Filament\Support\Contracts\HasLabel;

enum GoalMetric: string implements HasLabel
{
    case PaidInvoiceCount = 'paid_invoice_count';

    case PaidInvoiceAmount = 'paid_invoice_amount';

    case Points = 'points';

    public function getLabel(): string
    {
        return __('gamification::enums/goal-metric.'.$this->value);
    }

    public function isMoney(): bool
    {
        return $this === self::PaidInvoiceAmount;
    }
}
