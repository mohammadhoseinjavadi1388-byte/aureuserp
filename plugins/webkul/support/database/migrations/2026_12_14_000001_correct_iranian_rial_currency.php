<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Brings an Iranian rial row seeded from the old currency list in line with the current one:
 * the word «ریال» as its symbol, and no decimal places, because the rial has no minor unit in
 * use. Only a row that still carries the old seeded symbol and precision is changed, so a
 * currency the user has edited keeps its values.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('currencies')
            ->where('name', 'IRR')
            ->where('symbol', '﷼')
            ->where('decimal_places', 2)
            ->update([
                'symbol'         => 'ریال',
                'decimal_places' => 0,
                'rounding'       => 1,
                'updated_at'     => now(),
            ]);
    }

    public function down(): void {}
};
