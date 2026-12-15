<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The money columns of the accounting tables were decimal(15,4): eleven digits before the point.
 * The connection does not run MySQL in strict mode, so an amount of 100 billion rial or more (a
 * dollar invoice of about 87,000 USD at 1,150,000 rial) was silently stored as
 * 99,999,999,999.9999. Every money column becomes decimal(24,4), twenty digits before the point.
 * Each column keeps the nullable flag, default and comment its create migration gives it.
 *
 * down() narrows them back to decimal(15,4); an amount that no longer fits is then clamped by
 * the database, so roll back only before such amounts exist.
 */
return new class extends Migration
{
    /**
     * @var array<string, array<string, array{nullable: bool, default: int|null, comment: string}>>
     */
    private const COLUMNS = [
        'accounts_account_moves' => [
            'amount_untaxed'                    => ['nullable' => true, 'default' => null, 'comment' => 'Untaxed Amount'],
            'amount_tax'                        => ['nullable' => true, 'default' => null, 'comment' => 'Tax Amount'],
            'amount_total'                      => ['nullable' => true, 'default' => null, 'comment' => 'Total Amount'],
            'amount_residual'                   => ['nullable' => true, 'default' => null, 'comment' => 'Residual Amount'],
            'amount_untaxed_signed'             => ['nullable' => true, 'default' => null, 'comment' => 'Untaxed Amount Signed'],
            'amount_untaxed_in_currency_signed' => ['nullable' => true, 'default' => null, 'comment' => 'Untaxed Amount in Currency Signed'],
            'amount_tax_signed'                 => ['nullable' => true, 'default' => null, 'comment' => 'Tax Amount Signed'],
            'amount_total_signed'               => ['nullable' => true, 'default' => null, 'comment' => 'Total Amount Signed'],
            'amount_total_in_currency_signed'   => ['nullable' => true, 'default' => null, 'comment' => 'Total Amount in Currency Signed'],
            'amount_residual_signed'            => ['nullable' => true, 'default' => null, 'comment' => 'Residual Amount Signed'],
            'quick_edit_total_amount'           => ['nullable' => true, 'default' => null, 'comment' => 'Quick Edit Total Amount'],
        ],
        'accounts_account_move_lines' => [
            'debit'                    => ['nullable' => true, 'default' => null, 'comment' => 'Debit'],
            'credit'                   => ['nullable' => true, 'default' => null, 'comment' => 'Credit'],
            'balance'                  => ['nullable' => true, 'default' => null, 'comment' => 'Balance'],
            'amount_currency'          => ['nullable' => true, 'default' => null, 'comment' => 'Amount in Currency'],
            'tax_base_amount'          => ['nullable' => true, 'default' => null, 'comment' => 'Base Amount'],
            'amount_residual'          => ['nullable' => true, 'default' => null, 'comment' => 'Residual Amount'],
            'amount_residual_currency' => ['nullable' => true, 'default' => null, 'comment' => 'Residual Amount in Currency'],
            'price_unit'               => ['nullable' => true, 'default' => null, 'comment' => 'Price Unit'],
            'price_subtotal'           => ['nullable' => true, 'default' => null, 'comment' => 'Subtotal'],
            'price_total'              => ['nullable' => true, 'default' => null, 'comment' => 'Total'],
            'discount_amount_currency' => ['nullable' => true, 'default' => null, 'comment' => 'Discount Amount in Currency'],
            'discount_balance'         => ['nullable' => true, 'default' => null, 'comment' => 'Discount Balance'],
        ],
        'accounts_account_payments' => [
            'amount'                         => ['nullable' => true, 'default' => null, 'comment' => 'Amount'],
            'amount_company_currency_signed' => ['nullable' => true, 'default' => null, 'comment' => 'Amount in Company Currency Signed'],
        ],
        'accounts_partial_reconciles' => [
            'amount'                 => ['nullable' => true, 'default' => null, 'comment' => 'Amount'],
            'debit_amount_currency'  => ['nullable' => true, 'default' => null, 'comment' => 'Debit Amount Currency'],
            'credit_amount_currency' => ['nullable' => true, 'default' => null, 'comment' => 'Credit Amount Currency'],
        ],
        'accounts_payment_registers' => [
            'amount'                 => ['nullable' => true, 'default' => null, 'comment' => 'Amount'],
            'custom_user_amount'     => ['nullable' => true, 'default' => null, 'comment' => 'Custom User Amount'],
            'source_amount'          => ['nullable' => true, 'default' => null, 'comment' => 'Source Amount'],
            'source_amount_currency' => ['nullable' => true, 'default' => null, 'comment' => 'Source Amount Currency'],
        ],
        'accounts_bank_statements' => [
            'balance_start'    => ['nullable' => false, 'default' => 0, 'comment' => 'Starting Balance'],
            'balance_end'      => ['nullable' => false, 'default' => 0, 'comment' => 'Ending Balance'],
            'balance_end_real' => ['nullable' => false, 'default' => 0, 'comment' => 'Real Ending Balance'],
        ],
        'accounts_bank_statement_lines' => [
            'amount'          => ['nullable' => true, 'default' => null, 'comment' => 'Amount'],
            'amount_currency' => ['nullable' => true, 'default' => null, 'comment' => 'Amount Currency'],
            'amount_residual' => ['nullable' => true, 'default' => null, 'comment' => 'Amount Residual'],
        ],
        'accounts_payment_due_terms' => [
            'value_amount' => ['nullable' => true, 'default' => 0, 'comment' => 'Value Amount'],
        ],
    ];

    public function up(): void
    {
        $this->resize(24, 4);
    }

    public function down(): void
    {
        $this->resize(15, 4);
    }

    private function resize(int $precision, int $scale): void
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

            Schema::table($table, function (Blueprint $blueprint) use ($present, $precision, $scale): void {
                foreach ($present as $column => $definition) {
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
