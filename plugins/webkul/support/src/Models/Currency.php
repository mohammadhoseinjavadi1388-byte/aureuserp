<?php

namespace Webkul\Support\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use InvalidArgumentException;
use ResourceBundle;
use Throwable;
use Webkul\Field\Traits\HasCustomFields;
use Webkul\Support\Database\Factories\CurrencyFactory;
use Webkul\Support\Models\Concerns\HasTranslatedNames;

/**
 * The currencies table keeps an English full name per currency. For display only, display_name gives
 * the name in the viewer's language («ریال ایران» for IRR in Persian) from the intl extension; the
 * stored code and full name stay what money formatting, exports and the API use.
 */
class Currency extends Model
{
    use HasCustomFields, HasFactory, HasTranslatedNames;

    /**
     * Names already looked up, by locale and code.
     *
     * @var array<string, array<string, ?string>>
     */
    protected static array $translatedNames = [];

    protected $fillable = [
        'name',
        'symbol',
        'iso_numeric',
        'decimal_places',
        'full_name',
        'rounding',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];

    public function getCodeAttribute(): ?string
    {
        return $this->name;
    }

    /**
     * The full name in the viewer's language, or the stored full name when it cannot be translated.
     */
    protected function displayName(): Attribute
    {
        return Attribute::get(
            fn (): ?string => static::displayNameFor($this->attributes['name'] ?? null, $this->attributes['full_name'] ?? null),
        );
    }

    public function translatedName(): ?string
    {
        return $this->display_name;
    }

    /**
     * The name of the currency with this ISO code in the given language, by default the viewer's: the
     * intl extension's name, else the support::models/currency.names translation for codes intl does not
     * name in that language. The stored full name is kept for English and for a code neither knows.
     */
    public static function displayNameFor(?string $code, ?string $storedName, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();

        if (
            blank($code)
            || $locale === ''
            || Str::startsWith(Str::lower($locale), 'en')
        ) {
            return $storedName;
        }

        $code = strtoupper($code);

        if (! array_key_exists($code, static::$translatedNames[$locale] ?? [])) {
            static::$translatedNames[$locale][$code] = static::lookUpTranslatedName($code, $locale)
                ?? static::fallbackTranslatedName($code, $locale);
        }

        return static::$translatedNames[$locale][$code] ?? $storedName;
    }

    /**
     * Currencies for a select field, keyed by id and labelled with the name in the viewer's language
     * («ریال ایران»), in that language's alphabetical order. With a search, only those whose code,
     * translated name or stored English name contains it: an exact code or name first, then those that
     * start with it.
     *
     * @return array<int, string>
     */
    public static function selectOptions(?string $search = null): array
    {
        $needle = static::searchKey($search);

        $exact = [];

        $startsWith = [];

        $contains = [];

        foreach (static::query()->get(['id', 'name', 'full_name']) as $currency) {
            $label = (string) $currency->display_name;

            if ($needle === '') {
                $startsWith[$currency->getKey()] = $label;

                continue;
            }

            $haystacks = [
                static::searchKey($currency->getAttribute('name')),
                static::searchKey($label),
                static::searchKey($currency->getAttribute('full_name')),
            ];

            if (in_array($needle, $haystacks, true)) {
                $exact[$currency->getKey()] = $label;

                continue;
            }

            foreach ($haystacks as $haystack) {
                if (str_starts_with($haystack, $needle)) {
                    $startsWith[$currency->getKey()] = $label;

                    continue 2;
                }
            }

            foreach ($haystacks as $haystack) {
                if (str_contains($haystack, $needle)) {
                    $contains[$currency->getKey()] = $label;

                    continue 2;
                }
            }
        }

        return static::sortedByLabel($exact) + static::sortedByLabel($startsWith) + static::sortedByLabel($contains);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public static function findByCode(?string $code): ?self
    {
        if (blank($code)) {
            return null;
        }

        return static::query()->where('name', $code)->first();
    }

    public static function resolveDefault(?Country $country = null): ?self
    {
        return $country?->currency
            ?? static::findByCode(config('app.currency'))
            ?? static::query()->first();
    }

    public function rates(): HasMany
    {
        return $this->hasMany(CurrencyRate::class);
    }

    public function companies(): HasMany
    {
        return $this->hasMany(Company::class);
    }

    public function isInUse(): bool
    {
        return $this->companies()->exists();
    }

    public function convert(float|int $fromAmount, Currency $toCurrency, ?Company $company = null, $date = null, bool $round = true): float
    {
        $base = $this ?? $toCurrency;

        $toCurrency = $toCurrency ?? $this;

        if ($fromAmount) {
            $rate = $this->getConversionRate($base, $toCurrency, $company, $date);

            $toAmount = $fromAmount * $rate;
        } else {
            return 0.0;
        }

        return $round ? $toCurrency->round($toAmount) : $toAmount;
    }

    public function getConversionRate($fromCurrency, $toCurrency, $company = null, $date = null)
    {
        if ($fromCurrency->id === $toCurrency->id) {
            return 1;
        }

        $company = $company ?? current_company();

        $date = $date ?? now()->toDateString();

        $fromRate = $this->resolveRate($fromCurrency, $company, $date);

        $toRate = $this->resolveRate($toCurrency, $company, $date);

        return $toRate / $fromRate;
    }

    /**
     * Whether a rate for this currency is recorded on or before the date, globally or for the
     * company. Without one a conversion falls back to 1:1.
     */
    public function hasRateOn(?Company $company, string $date): bool
    {
        return $this->rates()
            ->where(function ($query) use ($company) {
                $query->whereNull('company_id');

                if ($company) {
                    $query->orWhere('company_id', $company->id);
                }
            })
            ->whereDate('name', '<=', $date)
            ->where('rate', '>', 0)
            ->exists();
    }

    protected function resolveRate(self $currency, ?Company $company, string $date): float
    {
        $rate = $currency->rates()
            ->where(function ($query) use ($company) {
                $query->whereNull('company_id');

                if ($company) {
                    $query->orWhere('company_id', $company->id);
                }
            })
            ->whereDate('name', '<=', $date)
            ->orderByDesc('name')
            ->value('rate');

        return $rate > 0 ? (float) $rate : 1.0;
    }

    public function round(float $amount): float
    {
        return float_round($amount, precisionRounding: $this->rounding);
    }

    public function compareAmounts($amount1, $amount2)
    {
        return float_compare($amount1, $amount2, precisionRounding: $this->rounding);
    }

    public function isZero($amount)
    {
        return $this->floatIsZero($amount, precisionRounding: $this->rounding);
    }

    protected function floatIsZero($value, $precisionDigits = null, $precisionRounding = null)
    {
        $epsilon = $this->floatCheckPrecision($precisionDigits, $precisionRounding);

        return $value == 0.0 || abs($this->floatRound($value, $epsilon)) < $epsilon;
    }

    protected function floatCheckPrecision($precisionDigits = null, $precisionRounding = null)
    {
        if ($precisionRounding !== null && $precisionDigits === null) {
            if ($precisionRounding <= 0) {
                throw new InvalidArgumentException("precision_rounding must be positive, got {$precisionRounding}");
            }

            return $precisionRounding;
        } elseif ($precisionDigits !== null && $precisionRounding === null) {
            if (! is_int($precisionDigits) && ! $this->isInteger($precisionDigits)) {
                throw new InvalidArgumentException("precision_digits must be a non-negative integer, got {$precisionDigits}");
            }

            if ($precisionDigits < 0) {
                throw new InvalidArgumentException("precision_digits must be a non-negative integer, got {$precisionDigits}");
            }

            return pow(10, -$precisionDigits);
        } else {
            throw new InvalidArgumentException('exactly one of precision_digits and precision_rounding must be specified');
        }
    }

    protected function floatRound($value, $precisionRounding)
    {
        if ($precisionRounding == 0) {
            return $value;
        }

        return round($value / $precisionRounding) * $precisionRounding;
    }

    protected function isInteger($value)
    {
        return is_numeric($value) && floatval($value) == intval($value);
    }

    protected static function lookUpTranslatedName(string $code, string $locale): ?string
    {
        if (! class_exists(ResourceBundle::class)) {
            return null;
        }

        try {
            $name = ResourceBundle::create($locale, 'ICUDATA-curr')?->get('Currencies')?->get($code)?->get(1);
        } catch (Throwable) {
            return null;
        }

        return is_string($name) && $name !== '' && strcasecmp($name, $code) !== 0 ? $name : null;
    }

    /**
     * The name the support::models/currency.names translations give a code, in that language only.
     */
    protected static function fallbackTranslatedName(string $code, string $locale): ?string
    {
        $key = 'support::models/currency.names.'.$code;

        if (! trans()->hasForLocale($key, $locale)) {
            return null;
        }

        $name = trans($key, [], $locale);

        return is_string($name) && $name !== '' ? $name : null;
    }

    protected static function newFactory()
    {
        return CurrencyFactory::new();
    }
}
