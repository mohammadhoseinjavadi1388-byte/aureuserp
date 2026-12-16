<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An invoice keeps the rate of its currency against the company currency, and every line is
 * converted with it. Eighteen decimals keep only twelve significant digits of a dollar rate of a
 * rial company (1/1,150,000 is kept as 0.000000869565217391), so 25,000,000 dollars came back as
 * 28,750,000,000,010 rial instead of 28,750,000,000,000. Thirty decimals keep every digit of the
 * rate the invoice computes, so a line converted after the invoice is reloaded gives the same
 * amount as before. The twelve digits before the point, the nullable flag and the comment stay.
 *
 * down() goes back to eighteen decimals; the extra digits are then rounded away.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('accounts_account_moves', 'invoice_currency_rate')) {
            return;
        }

        Schema::table('accounts_account_moves', function (Blueprint $table): void {
            $table->decimal('invoice_currency_rate', 42, 30)->nullable()->comment('Currency Rate')->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('accounts_account_moves', 'invoice_currency_rate')) {
            return;
        }

        Schema::table('accounts_account_moves', function (Blueprint $table): void {
            $table->decimal('invoice_currency_rate', 30, 18)->nullable()->comment('Currency Rate')->change();
        });
    }
};
