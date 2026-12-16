<?php

namespace Webkul\Gamification\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Every rule scores an outcome the ERP can verify from its own records.
 * Nothing a person can create and finish alone is ever scored: each rule needs either
 * work that someone else gave, or proof that someone else recorded.
 */
enum PointRule: string implements HasLabel
{
    case InvoicePaid = 'invoice_paid';

    /**
     * The stored value is kept from the first version of the rule. It no longer scores the
     * click on Confirm: it scores a sales order whose first customer invoice was posted by
     * someone other than its salesperson.
     */
    case OrderConfirmed = 'order_confirmed';

    case OpportunityWon = 'opportunity_won';

    case ActivityDone = 'activity_done';

    case TaskDone = 'task_done';

    public function getLabel(): string
    {
        return __('gamification::enums/point-rule.'.$this->value);
    }

    /**
     * One sentence that says exactly when the rule scores, for the settings page and the rules list.
     */
    public function getHelp(): string
    {
        return __('gamification::enums/point-rule.help.'.$this->value);
    }

    /**
     * One sentence that says when the rule scores; getHelp() holds the full conditions.
     */
    public function getSummary(): string
    {
        return __('gamification::enums/point-rule.summary.'.$this->value);
    }

    /**
     * Name of the settings property that holds this rule's points.
     */
    public function pointsSetting(): string
    {
        return 'points_'.$this->value;
    }

    /**
     * Name of the settings property that caps how many different records of this rule can score
     * for one person in one day. Every rule is capped: a second person can be a willing colleague.
     */
    public function dailyCapSetting(): ?string
    {
        return 'daily_cap_'.$this->value;
    }

    /**
     * Sales results need a second person: the one who records the proof (the payment of an
     * invoice, the posting of an order's first invoice) must not be the one who scores.
     */
    public function needsSecondPerson(): bool
    {
        return match ($this) {
            self::InvoicePaid, self::OrderConfirmed => true,
            default => false,
        };
    }

    /**
     * Name of the settings property that switches this rule's second-person check on or off.
     * A rule that needs a second person and has no switch always needs one.
     */
    public function secondPersonSwitch(): ?string
    {
        return $this === self::InvoicePaid ? 'two_person_rule' : null;
    }
}
