<?php

namespace Webkul\Gamification\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Every rule scores an outcome the ERP can verify from its own records.
 * Raw counts a person can create and finish alone (leads added, messages posted) are never scored.
 */
enum PointRule: string implements HasLabel
{
    case InvoicePaid = 'invoice_paid';

    case OrderConfirmed = 'order_confirmed';

    case OpportunityWon = 'opportunity_won';

    case ActivityDone = 'activity_done';

    case TaskDone = 'task_done';

    public function getLabel(): string
    {
        return __('gamification::enums/point-rule.'.$this->value);
    }

    /**
     * Name of the settings property that holds this rule's points.
     */
    public function pointsSetting(): string
    {
        return 'points_'.$this->value;
    }

    /**
     * Name of the settings property that caps how many times a day this rule scores, if it is capped.
     */
    public function dailyCapSetting(): ?string
    {
        return match ($this) {
            self::ActivityDone, self::TaskDone, self::OpportunityWon => 'daily_cap_'.$this->value,
            default => null,
        };
    }

    /**
     * Money outcomes need a second person: the one who records the proof must not be the one who scores.
     */
    public function needsSecondPerson(): bool
    {
        return $this === self::InvoicePaid;
    }
}
