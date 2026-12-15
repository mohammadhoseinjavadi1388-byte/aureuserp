<?php

namespace Webkul\PluginManager\Console\Commands;

use Closure;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class LocalizeMasterData extends Command
{
    protected $signature = 'erp:localize-data
                            {--locale= : The locale to translate the seeded names into. Defaults to the application locale.}
                            {--dry-run : List the changes without saving them.}';

    protected $description = 'Translate the names of the records the installer seeded (stages, journals, payment terms, units and so on) into one locale.';

    protected const TRANSLATIONS = 'plugin-manager::master-data';

    /**
     * English values written by older seeders. A record that still holds one of them is renamed like the current original.
     *
     * @var array<string, array<string, list<string>>>
     */
    protected const LEGACY_ORIGINALS = [
        'leave-types' => [
            'compensatory-days' => ['Compensatory Days test'],
        ],
    ];

    /**
     * The seeded Monday to Friday attendances: day period => [hour from, hour to, duration in days].
     *
     * @var array<string, array{0: float, 1: float, 2: float}>
     */
    protected const SEEDED_PERIODS = [
        'morning'   => [8.0, 12.0, 0.5],
        'lunch'     => [12.0, 13.0, 0.0],
        'afternoon' => [13.0, 17.0, 0.5],
    ];

    /**
     * The seeded Monday to Friday week mapped onto the Saturday to Wednesday week used in Iran.
     *
     * @var array<string, string>
     */
    protected const PERSIAN_WORK_WEEK = [
        'monday'    => 'saturday',
        'tuesday'   => 'sunday',
        'wednesday' => 'monday',
        'thursday'  => 'tuesday',
        'friday'    => 'wednesday',
    ];

    protected const WEEK_DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    /**
     * The scope a journal's sequences are stored under.
     */
    protected const JOURNAL_SCOPE = 'Webkul\\Account\\Models\\Journal';

    /**
     * The words a journal adds to the name of a variant sequence, as in «Bank Transactions (Payment)».
     */
    protected const SEQUENCE_VARIANTS = 'accounts::models/journal.sequence-variants';

    protected string $locale = 'en';

    protected bool $dryRun = false;

    /**
     * @var list<array{table: string, id: int, column: string, from: ?string, to: string}>
     */
    protected array $changes = [];

    /**
     * New names planned in this run, by table and record id.
     *
     * @var array<string, array<int, string>>
     */
    protected array $renamed = [];

    /**
     * Attendance ids whose day was already moved in this run.
     *
     * @var array<int, true>
     */
    protected array $movedAttendances = [];

    /**
     * @var list<string>
     */
    protected array $notes = [];

    public function handle(): int
    {
        $this->resetState();

        $this->locale = (string) ($this->option('locale') ?: config('app.locale'));

        $this->dryRun = (bool) $this->option('dry-run');

        if (! Lang::hasForLocale(self::TRANSLATIONS.'.companies.my-company', $this->locale)) {
            $this->error("There are no master data names for the locale \"{$this->locale}\".");

            $this->line('Available locales: '.implode(', ', array_keys(config('app.supported_locales', ['en' => []]))));

            return self::FAILURE;
        }

        if (! Schema::hasTable('companies')) {
            $this->error('The ERP is not installed yet. Run php artisan erp:install first.');

            return self::FAILURE;
        }

        $run = function (): void {
            foreach ($this->targets() as $target) {
                $this->planTarget($target);
            }

            $this->planJournalSequenceNames();

            $this->planHierarchyNames('products_categories', 'full_name');

            $this->planHierarchyNames('employees_departments', 'complete_name');

            $this->planWorkWeek();

            $this->planAttendanceNames();

            if (! $this->dryRun) {
                $this->applyChanges();
            }
        };

        if ($this->dryRun) {
            $run();
        } else {
            DB::transaction($run);
        }

        $this->report();

        return self::SUCCESS;
    }

    /**
     * Artisan keeps one instance of a command per process, so a second call must not see the first call's plan.
     */
    protected function resetState(): void
    {
        $this->changes = [];

        $this->renamed = [];

        $this->movedAttendances = [];

        $this->notes = [];
    }

    /**
     * Every table that holds seeded names, the translation group for it and the columns to rename.
     * A column maps to null for a plain value, or to a sprintf format for a value stored inside markup.
     *
     * @return list<array{group: string, table: string, columns?: array<string, ?string>, scope?: Closure(Builder): Builder}>
     */
    protected function targets(): array
    {
        return [
            ['group' => 'companies', 'table' => 'companies'],
            [
                'group' => 'companies',
                'table' => 'partners_partners',
                'scope' => fn (Builder $query): Builder => $query->whereIn(
                    'id',
                    DB::table('companies')->whereNotNull('partner_id')->select('partner_id'),
                ),
            ],
            ['group' => 'activity-types', 'table' => 'activity_types', 'columns' => ['name' => null, 'summary' => null]],
            ['group' => 'activity-plans', 'table' => 'activity_plans'],
            ['group' => 'activity-plan-steps', 'table' => 'activity_plan_templates', 'columns' => ['summary' => null, 'note' => '<p>%s</p>']],
            ['group' => 'uom-categories', 'table' => 'unit_of_measure_categories'],
            ['group' => 'uoms', 'table' => 'unit_of_measures'],
            ['group' => 'utm-stages', 'table' => 'utm_stages'],
            ['group' => 'utm-campaigns', 'table' => 'utm_campaigns', 'columns' => ['name' => null, 'title' => null]],
            ['group' => 'utm-mediums', 'table' => 'utm_mediums'],
            ['group' => 'utm-sources', 'table' => 'utm_sources'],
            ['group' => 'calendars', 'table' => 'calendars'],
            ['group' => 'journals', 'table' => 'accounts_journals'],
            ['group' => 'sequences', 'table' => 'sequences'],
            ['group' => 'payment-methods', 'table' => 'accounts_payment_methods'],
            ['group' => 'payment-methods', 'table' => 'accounts_payment_method_lines'],
            ['group' => 'payment-terms', 'table' => 'accounts_payment_terms'],
            ['group' => 'payment-term-notes', 'table' => 'accounts_payment_terms', 'columns' => ['note' => '<p>%s</p>']],
            ['group' => 'tax-groups', 'table' => 'accounts_tax_groups'],
            ['group' => 'tax-labels', 'table' => 'accounts_taxes', 'columns' => ['invoice_label' => null]],
            ['group' => 'account-tags', 'table' => 'accounts_account_tags'],
            ['group' => 'incoterms', 'table' => 'accounts_incoterms'],
            ['group' => 'accounts', 'table' => 'accounts_accounts'],
            ['group' => 'crm-stages', 'table' => 'crm_stages'],
            ['group' => 'crm-lost-reasons', 'table' => 'crm_lost_reasons'],
            ['group' => 'crm-recurring-plans', 'table' => 'crm_recurring_plans'],
            ['group' => 'crm-partner-levels', 'table' => 'crm_partner_levels'],
            ['group' => 'crm-tags', 'table' => 'crm_tags'],
            ['group' => 'sales-teams', 'table' => 'sales_teams'],
            ['group' => 'price-lists', 'table' => 'products_product_price_lists'],
            ['group' => 'product-categories', 'table' => 'products_categories'],
            ['group' => 'project-stages', 'table' => 'projects_project_stages'],
            ['group' => 'leave-types', 'table' => 'time_off_leave_types'],
            ['group' => 'leave-accrual-plans', 'table' => 'time_off_leave_accrual_plans'],
            ['group' => 'leave-mandatory-days', 'table' => 'time_off_leave_mandatory_days'],
            ['group' => 'employment-types', 'table' => 'employees_employment_types'],
            ['group' => 'job-positions', 'table' => 'employees_job_positions'],
            ['group' => 'job-position-descriptions', 'table' => 'employees_job_positions', 'columns' => ['description' => null]],
            ['group' => 'job-position-requirements', 'table' => 'employees_job_positions', 'columns' => ['requirements' => null]],
            ['group' => 'skill-types', 'table' => 'employees_skill_types'],
            ['group' => 'skill-levels', 'table' => 'employees_skill_levels'],
            ['group' => 'skills', 'table' => 'employees_skills'],
            ['group' => 'work-locations', 'table' => 'employees_work_locations'],
            ['group' => 'employee-categories', 'table' => 'employees_categories'],
            ['group' => 'departure-reasons', 'table' => 'employees_departure_reasons'],
            ['group' => 'departments', 'table' => 'employees_departments'],
            ['group' => 'partner-titles', 'table' => 'partners_titles'],
        ];
    }

    /**
     * Plan the renames for one table: only records whose value still equals the English seeded value.
     *
     * @param  array{group: string, table: string, columns?: array<string, ?string>, scope?: Closure(Builder): Builder}  $target
     */
    protected function planTarget(array $target): void
    {
        if (! Schema::hasTable($target['table'])) {
            return;
        }

        $translated = $this->translated($target['group']);

        foreach ($target['columns'] ?? ['name' => null] as $column => $format) {
            if (! Schema::hasColumn($target['table'], $column)) {
                continue;
            }

            $renames = [];

            foreach ($this->originals($target['group']) as $key => $originals) {
                $translation = $translated[$key] ?? null;

                if (! is_string($translation) || $translation === '') {
                    continue;
                }

                foreach ($originals as $original) {
                    $renames[$this->stored($original, $format)] = $this->stored($translation, $format);
                }
            }

            if ($renames === []) {
                continue;
            }

            $query = DB::table($target['table']);

            if (isset($target['scope'])) {
                $query = $target['scope']($query);
            }

            $rows = $query
                ->whereIn($column, array_map('strval', array_keys($renames)))
                ->orderBy('id')
                ->get(['id', $column]);

            foreach ($rows as $row) {
                $value = $row->{$column};

                if (! is_string($value) || ! array_key_exists($value, $renames)) {
                    continue;
                }

                $this->plan($target['table'], (int) $row->id, $column, $value, $renames[$value]);
            }
        }
    }

    /**
     * Rename the sequences a journal named after itself, such as «Bank Transactions (Payment)», while the name
     * still equals what the journal derived, in English or in this locale. The journal part follows the journal's
     * name after this run and the variant part is translated, so «Customer Invoices (Refund)» and
     * «فاکتورهای مشتری (Refund)» both become «فاکتورهای مشتری (برگشت)». A name the user typed is kept.
     */
    protected function planJournalSequenceNames(): void
    {
        if (
            ! Schema::hasTable('sequences')
            || ! Schema::hasTable('accounts_journals')
            || ! Schema::hasColumn('sequences', 'scope_type')
        ) {
            return;
        }

        $journals = DB::table('accounts_journals')->get(['id', 'name'])->keyBy('id');

        $englishJournalNames = [];

        foreach ($this->originals('journals') as $key => $originals) {
            $translation = $this->translated('journals')[$key] ?? null;

            if (is_string($translation) && $translation !== '') {
                $englishJournalNames[$translation] = $originals;
            }
        }

        $sequences = DB::table('sequences')
            ->where('scope_type', self::JOURNAL_SCOPE)
            ->orderBy('id')
            ->get(['id', 'scope_id', 'variant', 'name']);

        foreach ($sequences as $sequence) {
            $journal = $journals->get($sequence->scope_id);

            if (! $journal || ! is_string($sequence->name) || $this->isPlanned('sequences', (int) $sequence->id, 'name')) {
                continue;
            }

            $journalName = $this->renamed['accounts_journals'][$journal->id] ?? (string) $journal->name;

            $journalNames = array_values(array_unique([
                (string) $journal->name,
                $journalName,
                ...($englishJournalNames[$journalName] ?? []),
            ]));

            $variant = (string) $sequence->variant;

            $variantLabels = array_values(array_unique([
                $this->sequenceVariantLabel($variant, 'en'),
                $this->sequenceVariantLabel($variant, $this->locale),
            ]));

            $derivedNames = [];

            foreach ($journalNames as $name) {
                foreach ($variantLabels as $label) {
                    $derivedNames[] = $variant === '' ? $name : "{$name} ({$label})";
                }
            }

            $target = $variant === ''
                ? $journalName
                : $journalName.' ('.$this->sequenceVariantLabel($variant, $this->locale).')';

            if (in_array($sequence->name, $derivedNames, true)) {
                $this->plan('sequences', (int) $sequence->id, 'name', $sequence->name, $target);
            }
        }
    }

    /**
     * The words for a sequence variant such as "refund" in one locale, built the way the journal builds them.
     */
    protected function sequenceVariantLabel(string $variant, string $locale): string
    {
        return implode('-', array_map(
            fn (string $part): string => Lang::has(self::SEQUENCE_VARIANTS.'.'.$part, $locale, false)
                ? (string) Lang::get(self::SEQUENCE_VARIANTS.'.'.$part, [], $locale)
                : ucwords($part),
            array_filter(explode('-', $variant)),
        ));
    }

    protected function isPlanned(string $table, int $id, string $column): bool
    {
        foreach ($this->changes as $change) {
            if ($change['table'] === $table && $change['id'] === $id && $change['column'] === $column) {
                return true;
            }
        }

        return false;
    }

    /**
     * Keep a stored "Parent / Child" path in step with the names renamed in this run.
     */
    protected function planHierarchyNames(string $table, string $pathColumn): void
    {
        if (
            empty($this->renamed[$table])
            || ! Schema::hasTable($table)
            || ! Schema::hasColumn($table, $pathColumn)
        ) {
            return;
        }

        $rows = DB::table($table)->get(['id', 'parent_id', 'name', $pathColumn])->keyBy('id');

        foreach ($rows as $row) {
            $names = [];

            $touched = false;

            $visited = [];

            $current = $row;

            while ($current && ! isset($visited[$current->id])) {
                $visited[$current->id] = true;

                $touched = $touched || isset($this->renamed[$table][$current->id]);

                array_unshift($names, $this->renamed[$table][$current->id] ?? $current->name);

                $current = $current->parent_id ? $rows->get($current->parent_id) : null;
            }

            $path = implode(' / ', $names);

            if ($touched && $row->{$pathColumn} !== $path) {
                $this->plan($table, (int) $row->id, $pathColumn, $row->{$pathColumn}, $path);
            }
        }
    }

    /**
     * For Persian, move the seeded working schedule from Monday to Friday onto Saturday to Wednesday,
     * at the same hours, while its attendances still exactly match the seed.
     */
    protected function planWorkWeek(): void
    {
        if (
            $this->locale !== 'fa'
            || ! Schema::hasTable('calendars')
            || ! Schema::hasTable('calendar_attendances')
        ) {
            return;
        }

        $translatedName = $this->translated('calendars')['standard-40-hours'] ?? null;

        $names = array_values(array_filter([
            ...($this->originals('calendars')['standard-40-hours'] ?? []),
            is_string($translatedName) ? $translatedName : null,
        ]));

        $calendars = DB::table('calendars')
            ->whereIn('name', $names)
            ->orderBy('id')
            ->get(['id', 'name'])
            ->filter(fn (object $calendar): bool => in_array($calendar->name, $names, true));

        foreach ($calendars as $calendar) {
            $attendances = DB::table('calendar_attendances')
                ->where('calendar_id', $calendar->id)
                ->orderBy('id')
                ->get();

            if (! $this->matchesSeededWeek($attendances)) {
                continue;
            }

            foreach ($attendances as $attendance) {
                $day = self::PERSIAN_WORK_WEEK[$attendance->day_of_week];

                $this->plan('calendar_attendances', (int) $attendance->id, 'day_of_week', $attendance->day_of_week, $day);

                if ($attendance->name === $this->englishAttendanceName($attendance->day_of_week, $attendance->day_period)) {
                    $this->plan('calendar_attendances', (int) $attendance->id, 'name', $attendance->name, $this->attendanceName($day, $attendance->day_period));
                }

                $this->movedAttendances[(int) $attendance->id] = true;
            }

            $this->notes[] = sprintf(
                $this->dryRun
                    ? 'The working schedule "%s" would move from Monday to Friday onto Saturday to Wednesday, at the same hours (still 40 hours a week).'
                    : 'The working schedule "%s" moved from Monday to Friday onto Saturday to Wednesday, at the same hours (still 40 hours a week).',
                is_string($translatedName) ? $translatedName : $calendar->name,
            );
        }
    }

    /**
     * Rename attendances such as "Monday Morning" whose name still describes their own day and period.
     */
    protected function planAttendanceNames(): void
    {
        if (! Schema::hasTable('calendar_attendances')) {
            return;
        }

        $englishNames = [];

        foreach (self::WEEK_DAYS as $day) {
            foreach (array_keys(self::SEEDED_PERIODS) as $period) {
                $englishNames[] = $this->englishAttendanceName($day, $period);
            }
        }

        $attendances = DB::table('calendar_attendances')
            ->whereIn('name', $englishNames)
            ->orderBy('id')
            ->get(['id', 'name', 'day_of_week', 'day_period']);

        foreach ($attendances as $attendance) {
            if (
                isset($this->movedAttendances[(int) $attendance->id])
                || $attendance->name !== $this->englishAttendanceName((string) $attendance->day_of_week, (string) $attendance->day_period)
            ) {
                continue;
            }

            $this->plan(
                'calendar_attendances',
                (int) $attendance->id,
                'name',
                $attendance->name,
                $this->attendanceName($attendance->day_of_week, $attendance->day_period),
            );
        }
    }

    /**
     * @param  Collection<int, object>  $attendances
     */
    protected function matchesSeededWeek(Collection $attendances): bool
    {
        $expected = [];

        foreach (array_keys(self::PERSIAN_WORK_WEEK) as $day) {
            foreach (self::SEEDED_PERIODS as $period => [$hourFrom, $hourTo, $duration]) {
                $expected[] = $this->attendanceSignature($day, $period, $hourFrom, $hourTo, $duration);
            }
        }

        $actual = [];

        foreach ($attendances as $attendance) {
            if (
                filled($attendance->week_type ?? null)
                || filled($attendance->display_type ?? null)
                || filled($attendance->date_from ?? null)
                || filled($attendance->date_to ?? null)
                || filled($attendance->resource_type ?? null)
            ) {
                return false;
            }

            $actual[] = $this->attendanceSignature(
                (string) $attendance->day_of_week,
                (string) $attendance->day_period,
                (float) $attendance->hour_from,
                (float) $attendance->hour_to,
                (float) $attendance->duration_days,
            );
        }

        sort($expected);

        sort($actual);

        return $expected === $actual;
    }

    protected function attendanceSignature(string $day, string $period, float $hourFrom, float $hourTo, float $duration): string
    {
        return implode('|', [$day, $period, $hourFrom, $hourTo, $duration]);
    }

    protected function englishAttendanceName(string $day, string $period): string
    {
        return ucfirst($day).' '.ucfirst($period);
    }

    protected function attendanceName(string $day, string $period): string
    {
        return __(self::TRANSLATIONS.'.calendar-attendance', [
            'day'    => __("support::enums/day-of-week.{$day}", [], $this->locale),
            'period' => __("support::enums/day-period.{$period}", [], $this->locale),
        ], $this->locale);
    }

    /**
     * The English seeded values of one group, by key, including values written by older seeders.
     *
     * @return array<string, list<string>>
     */
    protected function originals(string $group): array
    {
        $english = Lang::get(self::TRANSLATIONS.'.'.$group, [], 'en');

        if (! is_array($english)) {
            return [];
        }

        $originals = [];

        foreach ($english as $key => $value) {
            if (is_string($value)) {
                $originals[$key] = [$value, ...(self::LEGACY_ORIGINALS[$group][$key] ?? [])];
            }
        }

        return $originals;
    }

    /**
     * @return array<string, mixed>
     */
    protected function translated(string $group): array
    {
        $translated = Lang::get(self::TRANSLATIONS.'.'.$group, [], $this->locale);

        return is_array($translated) ? $translated : [];
    }

    protected function stored(string $value, ?string $format): string
    {
        return $format === null ? $value : sprintf($format, htmlspecialchars($value, ENT_NOQUOTES));
    }

    protected function plan(string $table, int $id, string $column, ?string $from, string $to): void
    {
        if ($from === $to) {
            return;
        }

        $this->changes[] = [
            'table'  => $table,
            'id'     => $id,
            'column' => $column,
            'from'   => $from,
            'to'     => $to,
        ];

        if ($column === 'name') {
            $this->renamed[$table][$id] = $to;
        }
    }

    /**
     * Save the planned changes. Each update still requires the old value, so nothing changed meanwhile is overwritten.
     */
    protected function applyChanges(): void
    {
        foreach ($this->changes as $change) {
            DB::table($change['table'])
                ->where('id', $change['id'])
                ->when(
                    $change['from'] === null,
                    fn (Builder $query): Builder => $query->whereNull($change['column']),
                    fn (Builder $query): Builder => $query->where($change['column'], $change['from']),
                )
                ->update([$change['column'] => $change['to']]);
        }
    }

    protected function report(): void
    {
        if ($this->changes === []) {
            $this->info("Nothing to rename into \"{$this->locale}\": no record still holds an English seeded name.");
        } else {
            $this->table(
                ['Table', 'ID', 'Column', 'From', 'To'],
                array_map(fn (array $change): array => [
                    $change['table'],
                    $change['id'],
                    $change['column'],
                    Str::limit(strip_tags((string) $change['from']), 48),
                    Str::limit(strip_tags($change['to']), 48),
                ], $this->changes),
            );

            $this->info(sprintf(
                $this->dryRun
                    ? '%d values would be renamed into "%s". Nothing was saved (dry run).'
                    : '%d values were renamed into "%s".',
                count($this->changes),
                $this->locale,
            ));
        }

        foreach ($this->notes as $note) {
            $this->line($note);
        }

        $this->newLine();

        $this->line('Only values that still equal the original English seeded value are renamed, so names you changed yourself are kept.');

        $this->line('People, demo employees, account codes, currencies and countries are never renamed.');

        $this->line('A module you install later has its seeded names translated into the application language automatically. Run this command again only to translate into another language.');
    }
}
