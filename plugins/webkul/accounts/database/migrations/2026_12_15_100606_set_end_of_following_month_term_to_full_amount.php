<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * The seeded payment term "End of Following Month" («پایان ماه بعد») shipped with a single line of
 * 30%. A single line is the balancing line, so invoices were always due in full, but the term
 * form and its preview show 30% and warn that the lines do not add up to 100%.
 *
 * Only the seeded line is changed: the one line of its term that is 30%, due a number of days
 * (0) after the end of the next month, with 10 as the day of the next month. A term that has any
 * other line keeps its lines. If the term also carries the line the old model hook added (100%,
 * due on the invoice date, written by the same user within seconds of the term), that line is
 * removed, as migration 2026_12_15_100103 does for other terms. Changed and removed rows are kept
 * in a file under storage/app/migrations, named after the database, so down() can restore them.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('accounts_payment_due_terms') || ! Schema::hasTable('accounts_payment_terms')) {
            return;
        }

        $updatedIds = [];

        $removed = [];

        foreach (DB::table('accounts_payment_terms')->orderBy('id')->get() as $term) {
            $lines = DB::table('accounts_payment_due_terms')
                ->where('payment_id', $term->id)
                ->orderBy('id')
                ->get();

            $hookLine = $lines->count() === 2 && $this->isHookLine($lines->first(), $term)
                ? $lines->first()
                : null;

            $otherLines = $hookLine ? $lines->slice(1)->values() : $lines;

            if ($otherLines->count() !== 1 || ! $this->isSeededLine($otherLines->first())) {
                continue;
            }

            DB::table('accounts_payment_due_terms')
                ->where('id', $otherLines->first()->id)
                ->update(['value_amount' => 100, 'updated_at' => now()]);

            $updatedIds[] = $otherLines->first()->id;

            if ($hookLine) {
                $removed[] = (array) $hookLine;

                DB::table('accounts_payment_due_terms')->where('id', $hookLine->id)->delete();
            }
        }

        if ($updatedIds !== []) {
            File::ensureDirectoryExists(dirname($this->backupPath()));

            File::put($this->backupPath(), json_encode([
                'updated_ids' => $updatedIds,
                'removed'     => $removed,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('accounts_payment_due_terms') || ! File::exists($this->backupPath())) {
            return;
        }

        $backup = json_decode((string) File::get($this->backupPath()), true) ?: [];

        DB::table('accounts_payment_due_terms')
            ->whereIn('id', $backup['updated_ids'] ?? [])
            ->where('value', 'percent')
            ->where('value_amount', 100)
            ->update(['value_amount' => 30, 'updated_at' => now()]);

        foreach ($backup['removed'] ?? [] as $row) {
            if (DB::table('accounts_payment_terms')->where('id', $row['payment_id'] ?? null)->exists()
                && ! DB::table('accounts_payment_due_terms')->where('id', $row['id'] ?? null)->exists()) {
                DB::table('accounts_payment_due_terms')->insert($row);
            }
        }

        File::delete($this->backupPath());
    }

    protected function isSeededLine(object $line): bool
    {
        return $line->value === 'percent'
            && abs((float) $line->value_amount - 30) < 0.0001
            && $line->delay_type === 'days_after_end_of_next_month'
            && (int) $line->days_next_month === 10
            && (int) $line->nb_days === 0;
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

        return storage_path("app/migrations/2026_12_15_100606_end_of_following_month_term_{$database}.json");
    }
};
