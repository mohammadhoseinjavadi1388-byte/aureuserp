<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Until this release every payment term made through the form got an extra line from a model
 * hook: 100% due on the invoice date, on top of the lines the user entered. Invoices then
 * showed the whole amount due today and a zero or negative second instalment.
 *
 * Only a line that is provably that hook's line is removed: the first line of its term, with
 * exactly the hook's values, written by the same user within seconds of the term, on a term
 * whose other lines still add up to 100% on their own. A term made through the API (one line
 * only) and every seeded term keep their lines. The removed rows are kept in a file under
 * storage/app/migrations, named after the database, so down() can put them back.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('accounts_payment_due_terms') || ! Schema::hasTable('accounts_payment_terms')) {
            return;
        }

        $removed = [];

        foreach (DB::table('accounts_payment_terms')->orderBy('id')->get() as $term) {
            $lines = DB::table('accounts_payment_due_terms')
                ->where('payment_id', $term->id)
                ->orderBy('id')
                ->get();

            if ($lines->count() < 2) {
                continue;
            }

            $first = $lines->first();

            if (! $this->isHookLine($first, $term)) {
                continue;
            }

            $remainingPercent = $lines->slice(1)
                ->where('value', 'percent')
                ->sum(fn (object $line): float => (float) $line->value_amount);

            if (abs($remainingPercent - 100) > 0.0001) {
                continue;
            }

            $removed[] = (array) $first;

            DB::table('accounts_payment_due_terms')->where('id', $first->id)->delete();
        }

        if ($removed !== []) {
            File::ensureDirectoryExists(dirname($this->backupPath()));

            File::put($this->backupPath(), json_encode($removed, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('accounts_payment_due_terms') || ! File::exists($this->backupPath())) {
            return;
        }

        $removed = json_decode((string) File::get($this->backupPath()), true) ?: [];

        foreach ($removed as $row) {
            if (DB::table('accounts_payment_terms')->where('id', $row['payment_id'] ?? null)->exists()
                && ! DB::table('accounts_payment_due_terms')->where('id', $row['id'] ?? null)->exists()) {
                DB::table('accounts_payment_due_terms')->insert($row);
            }
        }

        File::delete($this->backupPath());
    }

    protected function isHookLine(object $line, object $term): bool
    {
        if (
            $line->value !== 'percent'
            || abs((float) $line->value_amount - 100) > 0.0001
            || $line->delay_type !== 'days_after'
            || (int) $line->days_next_month !== 10
            || (int) $line->nb_days !== 0
            || $line->creator_id != $term->creator_id
            || ! $line->created_at
            || ! $term->created_at
        ) {
            return false;
        }

        return abs(Carbon::parse($line->created_at)->diffInSeconds(Carbon::parse($term->created_at), false)) <= 5;
    }

    protected function backupPath(): string
    {
        $database = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) DB::connection()->getDatabaseName());

        return storage_path("app/migrations/2026_12_15_100103_removed_payment_due_terms_{$database}.json");
    }
};
