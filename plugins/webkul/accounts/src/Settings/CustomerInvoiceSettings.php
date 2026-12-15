<?php

namespace Webkul\Account\Settings;

use Spatie\LaravelSettings\Settings;

class CustomerInvoiceSettings extends Settings
{
    public bool $group_cash_rounding;

    public ?int $incoterm_id;

    /**
     * Entries dated on or before this day (Y-m-d) cannot be posted, reset to draft or
     * cancelled. Empty means nothing is locked.
     */
    public ?string $lock_date = null;

    public static function group(): string
    {
        return 'accounts_customer_invoice';
    }
}
