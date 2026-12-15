<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Webkul\Employee\Models\Employee;
use Webkul\TimeOff\Services\LeaveDuration;

/**
 * Time-off requests saved before leave was counted on the company working calendar kept the old
 * number of days: on a Saturday-to-Wednesday week, Wednesday to Saturday was stored as three
 * working days instead of two, so the balance showed too little leave left.
 *
 * Every request that is not refused or cancelled, and is counted in whole days, is counted again
 * with LeaveDuration, the service the time-off forms use. Only a request whose stored number of
 * days differs from the new count is changed; its length text is written again in the language it
 * was written in. The old values are kept in a file under storage/app/migrations, named after the
 * database, so down() can put them back on the rows that still hold the value this migration wrote.
 * Running it again changes nothing, because every request then already holds its count.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('time_off_leaves') || ! Schema::hasTable('employees_employees')) {
            return;
        }

        $backup = $this->readBackup();

        $employees = [];

        $leaves = DB::table('time_off_leaves')
            ->where(function (Builder $query): void {
                $query->whereNull('state')->orWhereNotIn('state', ['refuse', 'cancel']);
            })
            ->where(function (Builder $query): void {
                $query->whereNull('request_unit_half')->orWhere('request_unit_half', false);
            })
            ->where(function (Builder $query): void {
                $query->whereNull('request_unit_hours')->orWhere('request_unit_hours', false);
            })
            ->orderBy('id')
            ->get(['id', 'employee_id', 'request_date_from', 'request_date_to', 'date_from', 'date_to', 'number_of_days', 'duration_display']);

        foreach ($leaves as $leave) {
            $from = $leave->request_date_from ?? $leave->date_from;

            if (! $from) {
                continue;
            }

            $employee = $employees[$leave->employee_id] ??= Employee::query()
                ->withoutGlobalScopes()
                ->with(['company.country'])
                ->find($leave->employee_id);

            if (! $employee) {
                continue;
            }

            $start = Carbon::parse($from)->startOfDay();
            $end = Carbon::parse($leave->request_date_to ?? $leave->date_to ?? $from)->startOfDay();

            if ($end->lt($start)) {
                continue;
            }

            $oldDays = (float) $leave->number_of_days;
            $workingDays = LeaveDuration::countWorkingDays($start, $end, $employee);

            if (abs($workingDays - $oldDays) < 0.0001) {
                continue;
            }

            $display = $this->describeIn(
                $this->localeOf($leave->duration_display, $oldDays),
                $workingDays,
                LeaveDuration::countCalendarDays($start, $end) - $workingDays,
            );

            $backup[(string) $leave->id] ??= [
                'number_of_days'   => $leave->number_of_days,
                'duration_display' => $leave->duration_display,
            ];

            $backup[(string) $leave->id]['new_number_of_days'] = $workingDays;
            $backup[(string) $leave->id]['new_duration_display'] = $display;

            DB::table('time_off_leaves')
                ->where('id', $leave->id)
                ->update([
                    'number_of_days'   => $workingDays,
                    'duration_display' => $display,
                ]);
        }

        if ($backup !== []) {
            File::ensureDirectoryExists(dirname($this->backupPath()));

            File::put($this->backupPath(), json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('time_off_leaves') || ! File::exists($this->backupPath())) {
            return;
        }

        foreach ($this->readBackup() as $id => $values) {
            if (! isset($values['new_number_of_days'])) {
                continue;
            }

            $leave = DB::table('time_off_leaves')->where('id', (int) $id)->first(['number_of_days']);

            if (! $leave || abs((float) $leave->number_of_days - (float) $values['new_number_of_days']) >= 0.0001) {
                continue;
            }

            DB::table('time_off_leaves')
                ->where('id', (int) $id)
                ->update([
                    'number_of_days'   => $values['number_of_days'],
                    'duration_display' => $values['duration_display'],
                ]);
        }

        File::delete($this->backupPath());
    }

    /**
     * The language a stored length text was written in, found by the words it starts with for the
     * old number of days. Text in no known language, or no text, is written in the language the
     * installation was set up in.
     */
    protected function localeOf(?string $display, float $days): string
    {
        $defaultLocale = (string) (config('app.default_locale') ?: config('app.locale'));

        if (blank($display)) {
            return $defaultLocale;
        }

        $locales = array_unique([$defaultLocale, ...array_keys((array) config('app.supported_locales', []))]);

        foreach ($locales as $locale) {
            $working = trans_choice('time-off::services/leave-duration.working-days', $days, [
                'count' => LeaveDuration::formatNumber($days),
            ], $locale);

            if (str_starts_with($display, $working)) {
                return $locale;
            }
        }

        return $defaultLocale;
    }

    /**
     * «2 working days (+ 2 days off)» in the given language.
     */
    protected function describeIn(string $locale, int $workingDays, int $daysOff): string
    {
        $previousLocale = app()->getLocale();

        app()->setLocale($locale);

        try {
            return LeaveDuration::describeCounts($workingDays, $daysOff);
        } finally {
            app()->setLocale($previousLocale);
        }
    }

    /**
     * @return array<string, array{number_of_days: mixed, duration_display: ?string, new_number_of_days?: int, new_duration_display?: string}>
     */
    protected function readBackup(): array
    {
        if (! File::exists($this->backupPath())) {
            return [];
        }

        return json_decode((string) File::get($this->backupPath()), true) ?: [];
    }

    protected function backupPath(): string
    {
        $database = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) DB::connection()->getDatabaseName());

        return storage_path("app/migrations/2026_12_15_100701_recount_leave_days_{$database}.json");
    }
};
