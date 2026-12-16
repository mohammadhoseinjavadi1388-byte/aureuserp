<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The lock date: entries dated on or before it cannot be posted, reset to draft or cancelled.
 * It starts empty, so nothing is locked until the finance manager sets it.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        if (! $this->migrator->exists('accounts_customer_invoice.lock_date')) {
            $this->migrator->add('accounts_customer_invoice.lock_date', null);
        }
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('accounts_customer_invoice.lock_date');
    }
};
