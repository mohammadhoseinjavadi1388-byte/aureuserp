<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The amounts of payment transactions were decimal(15,4): eleven digits before the point, so
 * with MySQL not in strict mode an amount of 100 billion rial or more was silently stored as
 * 99,999,999,999.9999. They become decimal(24,4), keeping the nullable flag, default and comment
 * their create migration gives them.
 *
 * down() narrows them back; an amount that no longer fits is then clamped by the database.
 */
return new class extends Migration
{
    /**
     * @var array<string, array<string, array{nullable: bool, default: int|null, comment: string}>>
     */
    private const COLUMNS = [
        'payments_payment_transactions' => [
            'amount'          => ['nullable' => false, 'default' => 0, 'comment' => 'Amount'],
            'amount_currency' => ['nullable' => true, 'default' => 0, 'comment' => 'Amount Currency'],
            'amount_residual' => ['nullable' => true, 'default' => 0, 'comment' => 'Amount Residual'],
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
