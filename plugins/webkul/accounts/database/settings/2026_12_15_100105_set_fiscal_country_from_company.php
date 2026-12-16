<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The tax settings shipped with the United States as the fiscal country. A company that has
 * its own country set and still carries that shipped value gets its own country instead (Iran
 * for an Iranian company). A fiscal country the user picked is left as it is. Rows without a
 * company belong to the main company, the one the general settings name as default.
 */
return new class extends SettingsMigration
{
    private const SHIPPED_COUNTRY_ID = 233;

    public function up(): void
    {
        foreach ($this->fiscalCountryRows() as $row) {
            $countryId = $this->companyCountryId($row->company_id);

            if ($countryId === null || $countryId === self::SHIPPED_COUNTRY_ID) {
                continue;
            }

            if ((int) json_decode((string) $row->payload) !== self::SHIPPED_COUNTRY_ID) {
                continue;
            }

            DB::table('settings')->where('id', $row->id)->update([
                'payload'    => json_encode($countryId),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        foreach ($this->fiscalCountryRows() as $row) {
            $countryId = $this->companyCountryId($row->company_id);

            if ($countryId === null || $countryId === self::SHIPPED_COUNTRY_ID) {
                continue;
            }

            if ((int) json_decode((string) $row->payload) !== $countryId) {
                continue;
            }

            DB::table('settings')->where('id', $row->id)->update([
                'payload'    => json_encode(self::SHIPPED_COUNTRY_ID),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * @return iterable<int, object>
     */
    private function fiscalCountryRows(): iterable
    {
        if (! Schema::hasTable('settings') || ! Schema::hasTable('companies')) {
            return [];
        }

        $columns = Schema::hasColumn('settings', 'company_id')
            ? ['id', 'payload', 'company_id']
            : ['id', 'payload', DB::raw('NULL as company_id')];

        return DB::table('settings')
            ->where('group', 'accounts_taxes')
            ->where('name', 'account_fiscal_country_id')
            ->get($columns);
    }

    private function companyCountryId(?int $companyId): ?int
    {
        $companyId ??= $this->mainCompanyId();

        $countryId = $companyId
            ? DB::table('companies')->where('id', $companyId)->value('country_id')
            : null;

        return $countryId ? (int) $countryId : null;
    }

    /**
     * The company the settings fall back to: the one the general settings name, else the first.
     */
    private function mainCompanyId(): ?int
    {
        $payload = DB::table('settings')
            ->where('group', 'general')
            ->where('name', 'default_company_id')
            ->value('payload');

        $companyId = $payload !== null ? json_decode((string) $payload) : null;

        if (is_int($companyId) && $companyId > 0) {
            return $companyId;
        }

        $firstId = DB::table('companies')->min('id');

        return $firstId ? (int) $firstId : null;
    }
};
