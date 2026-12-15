<?php

namespace Webkul\Crm\Database\Seeders;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;

/**
 * erp:localize-data renames the English names these seeders write into the installation's language.
 * A seeder that runs again must find a record under its English name or under any of those translations,
 * or it adds an English copy next to the translated record.
 */
trait MatchesTranslatedSeedNames
{
    /**
     * The English seeded name and its translation in every supported language, taken from the same
     * master data list erp:localize-data renames from.
     *
     * @return list<string>
     */
    protected function seededNames(string $group, string $englishName): array
    {
        $translations = 'plugin-manager::master-data.'.$group;

        $originals = Lang::get($translations, [], 'en');

        $key = is_array($originals) ? array_search($englishName, $originals, true) : false;

        $names = [$englishName];

        if (! is_string($key)) {
            return $names;
        }

        $locales = array_keys(config('app.supported_locales', []));

        foreach ([...$locales, config('app.default_locale'), config('app.locale')] as $locale) {
            if (! is_string($locale) || ! Lang::hasForLocale("{$translations}.{$key}", $locale)) {
                continue;
            }

            $translation = Lang::get("{$translations}.{$key}", [], $locale);

            if (is_string($translation) && $translation !== '') {
                $names[] = $translation;
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * The id of the first record of the table that holds the English seeded name or one of its translations.
     *
     * @param  array<string, mixed>  $where
     */
    protected function seededRecordId(string $table, string $group, string $englishName, array $where = []): ?int
    {
        $id = DB::table($table)
            ->where($where)
            ->whereIn('name', $this->seededNames($group, $englishName))
            ->orderBy('id')
            ->value('id');

        return $id === null ? null : (int) $id;
    }
}
