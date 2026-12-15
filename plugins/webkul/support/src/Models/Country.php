<?php

namespace Webkul\Support\Models;

use Collator;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Locale;
use Normalizer;
use Webkul\Support\Database\Factories\CountryFactory;

/**
 * The countries table keeps one English name per country. For display, the name is given in the
 * viewer's language by the intl extension («ایران» for Iran in Persian), without renaming the stored data.
 */
class Country extends Model
{
    use HasFactory;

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
     * two-letter code contains it, those that start with it first. Arabic ي and ك, the half-space and
     * diacritics are ignored, so «امارات متحده» finds «امارات متحدهٔ عربی».
     *
     * @return array<int, string>
     */
    public static function selectOptions(?string $search = null): array
    {
        $needle = static::searchKey($search);

        $startsWith = [];

        $contains = [];

        foreach (static::query()->get(['id', 'code', 'name']) as $country) {
            $label = (string) $country->name;

            if ($needle === '') {
                $startsWith[$country->getKey()] = $label;

                continue;
            }

            $haystacks = [
                static::searchKey($label),
                static::searchKey($country->storedName()),
                static::searchKey($country->code),
            ];

            foreach ($haystacks as $haystack) {
                if (str_starts_with($haystack, $needle)) {
                    $startsWith[$country->getKey()] = $label;

                    continue 2;
                }
            }

            foreach ($haystacks as $haystack) {
                if (str_contains($haystack, $needle)) {
                    $contains[$country->getKey()] = $label;

                    continue 2;
                }
            }
        }

        return static::sortedByLabel($startsWith) + static::sortedByLabel($contains);
    }

    /**
     * The country a person typed or an import file holds: its two-letter code, its stored English name,
     * or its name in any supported language.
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

            foreach (static::query()->get(['id', 'code', 'name']) as $country) {
                $ids[static::searchKey($country->code)] ??= $country->getKey();

                $ids[static::searchKey($country->storedName())] ??= $country->getKey();

                foreach ($locales as $locale) {
                    $ids[static::searchKey(static::displayName($country->code, $country->storedName(), $locale))] ??= $country->getKey();
                }
            }

            unset($ids['']);

            return $ids;
        })[$key] ?? null;

        return $id === null ? null : static::query()->find($id);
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

    /**
     * A form of the text to compare searches on: lower case, without diacritics, the half-space or the
     * kashida, and with the Arabic forms of ی and ک replaced by the Persian ones.
     */
    protected static function searchKey(?string $value): string
    {
        $value = (string) $value;

        if ($value === '') {
            return '';
        }

        if (class_exists(Normalizer::class)) {
            $value = (string) Normalizer::normalize($value, Normalizer::FORM_D);
        }

        $value = (string) preg_replace('/[\p{Mn}\x{200C}\x{200D}\x{0640}]/u', '', $value);

        $value = strtr($value, ['ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک', 'ة' => 'ه']);

        return Str::squish(Str::lower($value));
    }

    /**
     * @param  array<int, string>  $labels
     * @return array<int, string>
     */
    protected static function sortedByLabel(array $labels): array
    {
        $collator = class_exists(Collator::class) ? Collator::create(app()->getLocale()) : null;

        if ($collator instanceof Collator) {
            $collator->asort($labels);

            return $labels;
        }

        asort($labels, SORT_NATURAL | SORT_FLAG_CASE);

        return $labels;
    }

    protected static function newFactory()
    {
        return CountryFactory::new();
    }
}
