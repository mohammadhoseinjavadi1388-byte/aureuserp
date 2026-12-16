<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An invoice keeps the rate of its currency against the company currency. Four decimals turn
 * a dollar invoice of a rial company (about 1/1,150,000) into 0, and the invoice is then
 * booked at face value, so the column keeps eighteen decimals like currency_rates.rate.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('accounts_account_moves', 'invoice_currency_rate')) {
            return;
        }

        Schema::table('accounts_account_moves', function (Blueprint $table): void {
            $table->decimal('invoice_currency_rate', 30, 18)->nullable()->comment('Currency Rate')->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('accounts_account_moves', 'invoice_currency_rate')) {
            return;
        }

        Schema::table('accounts_account_moves', function (Blueprint $table): void {
            $table->decimal('invoice_currency_rate', 15, 4)->nullable()->comment('Currency Rate')->change();
        });
    }
};
