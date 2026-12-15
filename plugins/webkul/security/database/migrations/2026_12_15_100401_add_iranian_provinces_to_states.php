<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the 31 provinces of Iran to an install whose states were seeded before they were in the seed data.
 *
 * The provinces are read from the seed data (src/Data/states.json), so both stay the same. Only the
 * provinces whose ISO 3166-2 code is missing for Iran are inserted, so the migration can run again. They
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

        $existingCodes = DB::table('states')
            ->where('country_id', $countryId)
            ->pluck('code')
            ->map(fn ($code): string => strtoupper((string) $code))
            ->all();

        $usePersian = config('app.default_locale') === 'fa';

        $now = now();

        $rows = collect($this->provinces())
            ->reject(fn (array $province): bool => in_array(strtoupper($province['code']), $existingCodes, true))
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
     * Removes the provinces this migration can add, except those an address, a company or a bank still uses.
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

        foreach (['partners_partners', 'companies', 'banks'] as $table) {
            if (Schema::hasTable($table)) {
                $query->whereNotIn('id', DB::table($table)->whereNotNull('state_id')->select('state_id'));
            }
        }

        $query->delete();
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
