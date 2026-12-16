<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The money columns of point-of-sale configurations, sessions, orders, lines, payments and cash
 * movements were decimal(15,4): eleven digits before the point, so with MySQL not in strict mode
 * an amount of 100 billion rial or more was silently stored as 99,999,999,999.9999. They become
 * decimal(24,4). The currency rate of an order and of a payment (decimal(15,4)) turns a dollar
 * rate of a rial company (about 1/1,150,000) into 0, so it keeps eighteen decimals like the
 * accounting rate. Each column keeps the nullable flag and default its create migration gives
 * it. Every change is guarded, so the migration does nothing where a table or column is missing.
 *
 * down() narrows them back; a value that no longer fits is then clamped by the database.
 */
return new class extends Migration
{
    /**
     * @var array<string, array<string, array{from: array{int, int}, to: array{int, int}, nullable: bool, default: int|null}>>
     */
    private const COLUMNS = [
        'pos_configs' => [
            'amount_authorized_diff' => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => true, 'default' => null],
        ],
        'pos_sessions' => [
            'cash_balance_start'     => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'cash_balance_end_real'  => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => true, 'default' => null],
            'cash_balance_end'       => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => true, 'default' => null],
            'cash_difference'        => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => true, 'default' => null],
            'cash_transaction_total' => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'total_payments_amount'  => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
        ],
        'pos_cash_movements' => [
            'amount' => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
        ],
        'pos_orders' => [
            'currency_rate'     => ['from' => [15, 4], 'to' => [30, 18], 'nullable' => false, 'default' => 1],
            'amount_untaxed'    => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'amount_tax'        => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'amount_total'      => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'amount_paid'       => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'amount_return'     => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'amount_difference' => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'total_cost'        => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'margin'            => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'tip_amount'        => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'amount_rounding'   => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
        ],
        'pos_order_lines' => [
            'price_unit'          => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'price_extra'         => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'price_subtotal'      => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'price_subtotal_incl' => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'price_tax'           => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'unit_cost'           => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'total_cost'          => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'margin'              => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
        ],
        'pos_payments' => [
            'amount'        => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'currency_rate' => ['from' => [15, 4], 'to' => [30, 18], 'nullable' => false, 'default' => 1],
        ],
    ];

    public function up(): void
    {
        $this->resize('to');
    }

    public function down(): void
    {
        $this->resize('from');
    }

    private function resize(string $size): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $present = array_filter(
                $columns,
                fn (string $column): bool => Schema::hasColumn($table, $column),
                ARRAY_FILTER_USE_KEY,
            );

            if ($present === []) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($present, $size): void {
                foreach ($present as $column => $definition) {
                    [$precision, $scale] = $definition[$size];

                    $blueprint->decimal($column, $precision, $scale)
                        ->nullable($definition['nullable'])
                        ->default($definition['default'])
                        ->change();
                }
            });
        }
    }
};
