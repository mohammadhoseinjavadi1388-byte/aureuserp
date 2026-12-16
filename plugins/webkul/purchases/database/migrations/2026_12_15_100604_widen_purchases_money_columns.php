<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The money columns of purchase orders were decimal(15,4) and those of their lines decimal(15,2),
 * so with MySQL not in strict mode an order of 100 billion rial or more (lines: 10 trillion) was
 * silently clamped. They become decimal(24,4). The order's currency rate (order currency per one
 * unit of the company currency) was decimal(15,6), which turns a dollar rate of a rial company
 * (about 1/1,150,000) into 0.000001, so it keeps eighteen decimals like the accounting rate.
 * Each column keeps the nullable flag and default its create migration gives it. Every change is
 * guarded, so the migration does nothing where a table or column is missing.
 *
 * down() narrows them back; a value that no longer fits is then clamped by the database.
 */
return new class extends Migration
{
    /**
     * @var array<string, array<string, array{from: array{int, int}, to: array{int, int}, nullable: bool, default: int|null}>>
     */
    private const COLUMNS = [
        'purchases_orders' => [
            'untaxed_amount'  => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'tax_amount'      => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'total_amount'    => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'total_cc_amount' => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'currency_rate'   => ['from' => [15, 6], 'to' => [30, 18], 'nullable' => false, 'default' => 0],
        ],
        'purchases_order_lines' => [
            'price_unit'     => ['from' => [15, 2], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'price_subtotal' => ['from' => [15, 2], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'price_total'    => ['from' => [15, 2], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
            'price_total_cc' => ['from' => [15, 2], 'to' => [24, 4], 'nullable' => false, 'default' => 0],
        ],
        'purchases_requisition_lines' => [
            'price_unit' => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => true, 'default' => 0],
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
