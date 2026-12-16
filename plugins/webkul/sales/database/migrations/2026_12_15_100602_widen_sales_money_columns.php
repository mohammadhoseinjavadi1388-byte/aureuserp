<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The money columns of quotations and orders were decimal(15,4): eleven digits before the point,
 * so with MySQL not in strict mode an order of 100 billion rial or more was silently stored as
 * 99,999,999,999.9999. They become decimal(24,4). The order's currency rate (order currency per
 * one unit of the company currency) was decimal(15,4), which turns a dollar rate of a rial
 * company (about 1/1,150,000) into 0, so it keeps eighteen decimals like the accounting rate.
 * Each column keeps the nullable flag, default and comment its create migration gives it.
 *
 * down() narrows them back; a value that no longer fits is then clamped by the database.
 */
return new class extends Migration
{
    /**
     * @var array<string, array<string, array{from: array{int, int}, to: array{int, int}, nullable: bool, default: int|null, comment: string}>>
     */
    private const COLUMNS = [
        'sales_orders' => [
            'currency_rate'  => ['from' => [15, 4], 'to' => [30, 18], 'nullable' => true, 'default' => 0, 'comment' => 'Currency Rate'],
            'amount_untaxed' => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => true, 'default' => 0, 'comment' => 'Untaxed Amount'],
            'amount_tax'     => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => true, 'default' => 0, 'comment' => 'Taxes'],
            'amount_total'   => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => true, 'default' => 0, 'comment' => 'Total'],
        ],
        'sales_order_lines' => [
            'price_unit'                => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => false, 'default' => 0, 'comment' => 'Price Unit'],
            'price_subtotal'            => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => true, 'default' => 0, 'comment' => 'Price Subtotal'],
            'price_total'               => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => true, 'default' => 0, 'comment' => 'Price Total'],
            'price_reduce_taxexcl'      => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => true, 'default' => 0, 'comment' => 'Price Reduce Tax excl'],
            'price_reduce_taxinc'       => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => true, 'default' => 0, 'comment' => 'Price Reduce Tax incl'],
            'purchase_price'            => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => true, 'default' => 0, 'comment' => 'Cost'],
            'margin'                    => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => true, 'default' => 0, 'comment' => 'Margin'],
            'untaxed_amount_invoiced'   => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => true, 'default' => 0, 'comment' => 'Untaxed Invoiced Amount'],
            'untaxed_amount_to_invoice' => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => true, 'default' => 0, 'comment' => 'Untaxed Amount To Invoice'],
            'technical_price_unit'      => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => true, 'default' => 0, 'comment' => 'Technical Price Unit'],
            'price_tax'                 => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => true, 'default' => 0, 'comment' => 'Total Tax'],
        ],
        'sales_order_options' => [
            'price_unit' => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => true, 'default' => null, 'comment' => 'Price Unit'],
        ],
        'sales_advance_payment_invoices' => [
            'fixed_amount' => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => true, 'default' => 0, 'comment' => 'Fixed Amount'],
            'amount'       => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => true, 'default' => 0, 'comment' => 'Amount'],
        ],
        'sales_teams' => [
            'invoiced_target' => ['from' => [15, 4], 'to' => [24, 4], 'nullable' => true, 'default' => 0, 'comment' => 'Invoiced Target'],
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
                        ->comment($definition['comment'])
                        ->change();
                }
            });
        }
    }
};
