<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * The two money rules get a daily limit per person, like the other rules: two colleagues
     * who post and pay each other's small invoices can no longer earn points without end.
     */
    public function up(): void
    {
        $this->migrator->add('gamification.daily_cap_invoice_paid', 5);
        $this->migrator->add('gamification.daily_cap_order_confirmed', 5);
    }

    public function down(): void
    {
        $this->migrator->delete('gamification.daily_cap_invoice_paid');
        $this->migrator->delete('gamification.daily_cap_order_confirmed');
    }
};
