<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A rate is stored as units of the currency per one unit of the company currency. For a rial
 * company a dollar is about 1/1,150,000, which six decimals cannot hold, so the column keeps
 * eighteen: a rate typed as 1150000 rial per dollar comes back exact to the rial.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('currency_rates', 'rate')) {
            return;
        }

        Schema::table('currency_rates', function (Blueprint $table): void {
            $table->decimal('rate', 30, 18)->default(1)->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('currency_rates', 'rate')) {
            return;
        }

        Schema::table('currency_rates', function (Blueprint $table): void {
            $table->decimal('rate', 15, 6)->default(1.000000)->change();
        });
    }
};
