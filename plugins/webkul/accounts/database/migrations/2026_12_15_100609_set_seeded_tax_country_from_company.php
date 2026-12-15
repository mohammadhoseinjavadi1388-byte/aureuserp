<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The two taxes the accounting plugin seeds ("15 %", one for sales and one for purchases) were
 * written with the United States as their country, whatever the company's country. A seeded
 * tax that still carries that shipped value gets the country of its company instead (Iran for
 * an Iranian company). Only rows with the seeded name, rate and type are changed; a tax the user
 * made, or a seeded tax whose country the user changed, is left as it is, and so is a company
 * without a country or in the United States.
 */
return new class extends Migration
{
    private const SHIPPED_COUNTRY_ID = 233;

    public function up(): void
    {
        foreach ($this->seededTaxes() as $tax) {
            $countryId = $this->companyCountryId($tax->company_id);

            if ($countryId === null || $countryId === self::SHIPPED_COUNTRY_ID || (int) $tax->country_id !== self::SHIPPED_COUNTRY_ID) {
                continue;
            }

            DB::table('accounts_taxes')->where('id', $tax->id)->update([
                'country_id' => $countryId,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        foreach ($this->seededTaxes() as $tax) {
            $countryId = $this->companyCountryId($tax->company_id);

            if ($countryId === null || $countryId === self::SHIPPED_COUNTRY_ID || (int) $tax->country_id !== $countryId) {
                continue;
            }

            DB::table('accounts_taxes')->where('id', $tax->id)->update([
                'country_id' => self::SHIPPED_COUNTRY_ID,
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * The taxes with the values the tax seeder writes: named "15 %", a 15 percent rate, for
     * sales or for purchases.
     *
     * @return iterable<int, object>
     */
    private function seededTaxes(): iterable
    {
        if (! Schema::hasTable('accounts_taxes') || ! Schema::hasTable('companies') || ! Schema::hasColumn('accounts_taxes', 'country_id')) {
            return [];
        }

        return DB::table('accounts_taxes')
            ->where('name', '15 %')
            ->where('amount_type', 'percent')
            ->where('amount', 15)
            ->whereIn('type_tax_use', ['sale', 'purchase'])
            ->get(['id', 'company_id', 'country_id']);
    }

    private function companyCountryId(?int $companyId): ?int
    {
        $countryId = $companyId
            ? DB::table('companies')->where('id', $companyId)->value('country_id')
            : null;

        return $countryId ? (int) $countryId : null;
    }
};
