<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the 31 provinces of Iran to an install whose states were seeded before they were in the seed data.
 *
 * The provinces are read from the seed data (src/Data/states.json), so both stay the same. A province is
 * inserted only when Iran has no state with its ISO 3166-2 code and no state with its Persian or English
 * name (someone may have added «تهران» by hand, without a code), so the migration can run again. They
 * are named in Persian when the installation was set up in Persian, and in English otherwise. On a fresh
 * install the countries are not seeded yet, so nothing is done here and the state seeder adds them.
 */
return new class extends Migration
{
    public function up(): void
    {
        $countryId = $this->iranId();

        if (! $countryId) {
            return;
        }

        $existingStates = DB::table('states')
            ->where('country_id', $countryId)
            ->get(['code', 'name']);

        $existingCodes = $existingStates
            ->pluck('code')
            ->filter(fn ($code): bool => filled($code))
            ->map(fn ($code): string => strtoupper(trim((string) $code)))
            ->all();

        $existingNames = $existingStates
            ->map(fn (object $state): string => $this->normalizeName($state->name))
            ->filter()
            ->all();

        $usePersian = config('app.default_locale') === 'fa';

        $now = now();

        $rows = collect($this->provinces())
            ->reject(fn (array $province): bool => in_array(strtoupper($province['code']), $existingCodes, true)
                || in_array($this->normalizeName($province['name']), $existingNames, true)
                || (filled($province['name_fa'] ?? null) && in_array($this->normalizeName($province['name_fa']), $existingNames, true)))
            ->map(fn (array $province): array => [
                'country_id' => $countryId,
                'name'       => $usePersian ? ($province['name_fa'] ?? $province['name']) : $province['name'],
                'code'       => $province['code'],
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->values()
            ->all();

        if ($rows !== []) {
            DB::table('states')->insert($rows);
        }
    }

    /**
     * Removes the provinces this migration can add, except those that a contact, a company, a bank, a lead,
     * an employee's work or private address or a lead-generation rule still uses.
     */
    public function down(): void
    {
        $countryId = $this->iranId();

        if (! $countryId) {
            return;
        }

        $query = DB::table('states')
            ->where('country_id', $countryId)
            ->whereIn('code', array_column($this->provinces(), 'code'));

        foreach ($this->stateReferences() as [$table, $column]) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                $query->whereNotIn('id', DB::table($table)->whereNotNull($column)->select($column));
            }
        }

        $query->delete();
    }

    /**
     * The columns that point at a state, as [table, column] pairs.
     *
     * @return list<array{0: string, 1: string}>
     */
    protected function stateReferences(): array
    {
        return [
            ['partners_partners', 'state_id'],
            ['companies', 'state_id'],
            ['banks', 'state_id'],
            ['crm_leads', 'state_id'],
            ['crm_reveal_rule_states', 'state_id'],
            ['employees_employees', 'state_id'],
            ['employees_employees', 'private_state_id'],
        ];
    }

    /**
     * A state name as it is compared: trimmed, in lower case, with the Arabic forms of ی and ک and the
     * half-space and repeated spaces evened out, so «تهران» typed by hand matches the seeded province.
     */
    protected function normalizeName(?string $name): string
    {
        $name = str_replace(['ي', 'ى', 'ك', "\u{200C}"], ['ی', 'ی', 'ک', ' '], (string) $name);

        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $name)));
    }

    protected function iranId(): ?int
    {
        $id = DB::table('countries')->where('code', 'IR')->value('id');

        return $id ? (int) $id : null;
    }

    /**
     * @return list<array{country_id: string, name: string, code: string, name_fa?: string}>
     */
    protected function provinces(): array
    {
        $path = base_path('plugins/webkul/security/src/Data/states.json');

        if (! File::exists($path)) {
            return [];
        }

        return collect(json_decode(File::get($path), true) ?: [])
            ->filter(fn (array $state): bool => str_starts_with((string) ($state['code'] ?? ''), 'IR-'))
            ->values()
            ->all();
    }
};
