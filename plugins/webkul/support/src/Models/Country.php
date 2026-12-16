<?php

namespace Webkul\Support\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Locale;
use ResourceBundle;
use Webkul\Support\Database\Factories\CountryFactory;
use Webkul\Support\Models\Concerns\HasTranslatedNames;

/**
 * The countries table keeps one English name per country. For display, the name is given in the
 * viewer's language by the intl extension («ایران» for Iran in Persian), without renaming the stored data.
 */
class Country extends Model
{
    use HasFactory, HasTranslatedNames;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'currency_id',
        'phone_code',
        'code',
        'name',
        'state_required',
        'zip_required',
    ];

    protected $casts = [
        'state_required' => 'boolean',
        'zip_required'   => 'boolean',
    ];

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_id');
    }

    public function states(): HasMany
    {
        return $this->hasMany(State::class, 'country_id');
    }

    /**
     * The name in the viewer's language. The stored English name is kept for English, without the intl
     * extension, and for a code intl does not know. Queries on the name column still see the stored name.
     */
    protected function name(): Attribute
    {
        return Attribute::get(
            fn (?string $value, array $attributes): ?string => static::displayName($attributes['code'] ?? null, $value),
        );
    }

    /**
     * The English name as it is stored, whatever the viewer's language.
     */
    public function storedName(): ?string
    {
        return $this->attributes['name'] ?? null;
    }

    /**
     * The name in the viewer's language, as the name attribute gives it.
     */
    public function translatedName(): ?string
    {
        return $this->name;
    }

    /**
     * The name of the country with this two-letter code in the given language, by default the viewer's,
     * or the stored name when it cannot be translated. Without a code the code is looked up by the stored name.
     */
    public static function displayName(?string $code, ?string $storedName, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();

        if (! static::translatesNamesInto($locale)) {
            return $storedName;
        }

        $code = filled($code) ? $code : static::codeForStoredName($storedName);

        if (! is_string($code) || strlen($code) !== 2) {
            return $storedName;
        }

        $name = Locale::getDisplayRegion('-'.strtoupper($code), $locale);

        if (! is_string($name) || $name === '' || strcasecmp($name, $code) === 0) {
            return $storedName;
        }

        return $name;
    }

    /**
     * Countries for a select field, keyed by id and labelled in the viewer's language, in that language's
     * alphabetical order. With a search, only the countries whose translated name, stored English name or
     * everyday name in a supported language («آمریکا», «انگلیس», "UK") contains it, or whose two- or
     * three-letter code starts with it: an exact name or code first, then those that start with it. Arabic
     * ي and ك, the half-space and diacritics are ignored, so «امارات متحده» finds «امارات متحدهٔ عربی».
     *
     * @return array<int, string>
     */
    public static function selectOptions(?string $search = null): array
    {
        $needle = static::searchKey($search);

        $exact = [];

        $startsWith = [];

        $contains = [];

        foreach (static::query()->get(['id', 'code', 'name']) as $country) {
            $label = (string) $country->name;

            if ($needle === '') {
                $startsWith[$country->getKey()] = $label;

                continue;
            }

            $names = [
                static::searchKey($label),
                static::searchKey($country->storedName()),
                ...static::aliasKeys($country->code),
            ];

            $codes = [
                static::searchKey($country->code),
                static::searchKey(static::alpha3Code($country->code)),
            ];

            if (in_array($needle, [...$names, ...$codes], true)) {
                $exact[$country->getKey()] = $label;

                continue;
            }

            foreach ([...$names, ...$codes] as $haystack) {
                if ($haystack !== '' && str_starts_with($haystack, $needle)) {
                    $startsWith[$country->getKey()] = $label;

                    continue 2;
                }
            }

            foreach ($names as $haystack) {
                if (str_contains($haystack, $needle)) {
                    $contains[$country->getKey()] = $label;

                    continue 2;
                }
            }
        }

        return static::sortedByLabel($exact) + static::sortedByLabel($startsWith) + static::sortedByLabel($contains);
    }

    /**
     * The country a person typed or an import file holds: its two- or three-letter code, its stored
     * English name, its name in any supported language, or an everyday name such as «آمریکا» or "UK".
     */
    public static function findByNameOrCode(?string $value): ?self
    {
        $key = static::searchKey($value);

        if ($key === '') {
            return null;
        }

        $id = once(function (): array {
            $ids = [];

            $locales = array_keys(config('app.supported_locales', []));

            $countries = static::query()->get(['id', 'code', 'name']);

            foreach ($countries as $country) {
                $ids[static::searchKey($country->code)] ??= $country->getKey();

                $ids[static::searchKey(static::alpha3Code($country->code))] ??= $country->getKey();

                $ids[static::searchKey($country->storedName())] ??= $country->getKey();

                foreach ($locales as $locale) {
                    $ids[static::searchKey(static::displayName($country->code, $country->storedName(), $locale))] ??= $country->getKey();
                }
            }

            foreach ($countries as $country) {
                foreach (static::aliasKeys($country->code) as $alias) {
                    $ids[$alias] ??= $country->getKey();
                }
            }

            unset($ids['']);

            return $ids;
        })[$key] ?? null;

        return $id === null ? null : static::query()->find($id);
    }

    /**
     * The everyday names of the country with this two-letter code in every supported language, as search
     * keys. They come from the support::models/country.aliases translations and are never stored.
     *
     * @return array<int, string>
     */
    protected static function aliasKeys(?string $code): array
    {
        if (blank($code)) {
            return [];
        }

        $aliases = once(function (): array {
            $keys = [];

            foreach (array_keys(config('app.supported_locales', [])) as $locale) {
                $translated = trans('support::models/country.aliases', [], $locale);

                if (! is_array($translated)) {
                    continue;
                }

                foreach ($translated as $countryCode => $names) {
                    foreach (preg_split('/[,،]/u', (string) $names) ?: [] as $name) {
                        $keys[strtoupper((string) $countryCode)][] = static::searchKey($name);
                    }
                }
            }

            return array_map(fn (array $names): array => array_values(array_unique(array_filter($names))), $keys);
        });

        return $aliases[strtoupper($code)] ?? [];
    }

    /**
     * The ISO three-letter code of the country with this two-letter code ("IRN" for "IR"), read from the
     * intl extension's ICU data, or null without it.
     */
    protected static function alpha3Code(?string $code): ?string
    {
        if (blank($code)) {
            return null;
        }

        $codes = once(function (): array {
            if (! class_exists(ResourceBundle::class)) {
                return [];
            }

            $mappings = ResourceBundle::create('supplementalData', 'ICUDATA', false)?->get('codeMappings');

            if (! $mappings instanceof ResourceBundle) {
                return [];
            }

            $codes = [];

            foreach ($mappings as $mapping) {
                if (! $mapping instanceof ResourceBundle || count($mapping) < 3) {
                    continue;
                }

                $alpha2 = (string) $mapping->get(0);

                $alpha3 = (string) $mapping->get(2);

                if (strlen($alpha2) === 2 && strlen($alpha3) === 3) {
                    $codes[$alpha2] = $alpha3;
                }
            }

            return $codes;
        });

        return $codes[strtoupper($code)] ?? null;
    }

    protected static function translatesNamesInto(string $locale): bool
    {
        return extension_loaded('intl')
            && $locale !== ''
            && ! Str::startsWith(Str::lower($locale), 'en');
    }

    /**
     * The code of the country with this stored name, for a model that was loaded with its name only,
     * as Eloquent does when it plucks the name column.
     */
    protected static function codeForStoredName(?string $storedName): ?string
    {
        if (blank($storedName)) {
            return null;
        }

        $codes = once(fn (): array => static::query()->toBase()->pluck('code', 'name')->all());

        return $codes[$storedName] ?? null;
    }

    protected static function newFactory()
    {
        return CountryFactory::new();
    }
}
