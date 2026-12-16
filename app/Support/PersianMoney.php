<?php

namespace App\Support;

use MessageFormatter;
use NumberFormatter;
use Throwable;
use Webkul\Support\Models\Currency;

class PersianMoney
{
    /**
     * Persian words with Latin digit characters; the Persian font draws the digits as Persian.
     */
    public const NUMBER_LOCALE = 'fa-u-nu-latn';

    protected const RIGHT_TO_LEFT_MARK = "\u{200F}";

    protected const LEFT_TO_RIGHT_MARK = "\u{200E}";

    /**
     * Symbol and decimal places by currency code. The class is bound as a scoped instance
     * (see AppServiceProvider), so each currency is read once per request or queued job.
     *
     * @var array<string, array{symbol: string, decimals: int}>
     */
    protected array $currencies = [];

    /**
     * Money is written the Persian way only for the Persian locale. Every other locale
     * keeps the output it had before this class existed.
     */
    public static function isActive(): bool
    {
        return JalaliDate::isActive();
    }

    /**
     * One shape for every amount: grouped Latin digits, then the currency's own symbol or
     * word after the number, for example «1,234,568 ریال» or «1,234.50 $». The symbol and
     * the number of decimals come from the currency record, not from what ICU knows about
     * the code, so a currency ICU has never heard of (toman) is written like any other.
     *
     * @param  Currency|string|null  $currency  a currency record, a currency code, or null for the default currency of the settings
     * @param  int|null  $decimalPlaces  overrides the decimal places of the currency record
     */
    public static function format(float|int|string|null $amount, Currency|string|null $currency = null, ?int $decimalPlaces = null): string
    {
        $amount = (float) $amount;

        ['symbol' => $symbol, 'decimals' => $decimals] = static::currency($currency);

        $number = number_format(abs($amount), max(0, $decimalPlaces ?? $decimals), '.', ',');

        return static::direct($number, $symbol, static::isBelowZero($amount, $number));
    }

    /**
     * The short form for dashboards: «1.2 میلیون ریال», «786 هزار $». The words for thousand,
     * million and so on are ICU's Persian ones; the currency is still read from its record.
     * ICU joins the number and the word with a no-break space, which IRANYekanX draws with
     * almost no width, so it is replaced by an ordinary space.
     *
     * @param  Currency|string|null  $currency  a currency record, a currency code, or null for the default currency of the settings
     */
    public static function compact(float|int|string|null $amount, Currency|string|null $currency = null): string
    {
        $amount = (float) $amount;

        $number = class_exists(MessageFormatter::class)
            ? MessageFormatter::formatMessage(self::NUMBER_LOCALE, '{0, number, :: compact-short}', [abs($amount)])
            : false;

        if ($number === false) {
            return static::format($amount, $currency);
        }

        $number = str_replace(["\u{00A0}", "\u{202F}"], ' ', $number);

        return static::direct($number, static::currency($currency)['symbol'], static::isBelowZero($amount, $number));
    }

    /**
     * @return array{symbol: string, decimals: int}
     */
    public function remember(string $code): array
    {
        return $this->currencies[$code] ??= static::describe(static::find($code), $code);
    }

    /**
     * @return array{symbol: string, decimals: int}
     */
    protected static function currency(Currency|string|null $currency): array
    {
        if ($currency instanceof Currency) {
            return static::describe($currency, (string) $currency->name);
        }

        return app(static::class)->remember(strtoupper(trim((string) ($currency ?: default_currency_code()))));
    }

    protected static function find(string $code): ?Currency
    {
        try {
            return Currency::findByCode($code);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * The record decides. ICU is asked only for what the record does not say: a code with
     * no record at all, or a record without decimal places.
     *
     * @return array{symbol: string, decimals: int}
     */
    protected static function describe(?Currency $currency, string $code): array
    {
        $symbol = $currency?->symbol;
        $decimals = $currency?->decimal_places;

        if ($currency !== null && filled($symbol) && $decimals !== null) {
            return ['symbol' => (string) $symbol, 'decimals' => (int) $decimals];
        }

        $known = static::askIntl($code);

        return [
            'symbol'   => filled($symbol) ? (string) $symbol : ($currency === null ? $known['symbol'] : $code),
            'decimals' => $decimals !== null ? (int) $decimals : $known['decimals'],
        ];
    }

    /**
     * @return array{symbol: string, decimals: int}
     */
    protected static function askIntl(string $code): array
    {
        $unknown = ['symbol' => $code, 'decimals' => 2];

        if (! class_exists(NumberFormatter::class) || preg_match('/^[A-Z]{3}$/', $code) !== 1) {
            return $unknown;
        }

        try {
            $formatter = new NumberFormatter('fa', NumberFormatter::CURRENCY);

            $formatter->setTextAttribute(NumberFormatter::CURRENCY_CODE, $code);

            return [
                'symbol'   => $formatter->getSymbol(NumberFormatter::CURRENCY_SYMBOL) ?: $code,
                'decimals' => (int) $formatter->getAttribute(NumberFormatter::FRACTION_DIGITS),
            ];
        } catch (Throwable) {
            return $unknown;
        }
    }

    /**
     * An amount that rounds to zero is not shown as «-0.00».
     */
    protected static function isBelowZero(float $amount, string $number): bool
    {
        return $amount < 0 && preg_match('/[1-9]/', $number) === 1;
    }

    /**
     * The same amount has to read the same in a table cell (which takes its direction from
     * its first letter), on a view page and inside a sentence: number first, currency after
     * it, minus sign on the left of the digits. Digits and symbols such as «$» carry no
     * direction of their own, so invisible marks are added where the text needs them: a
     * right-to-left mark in front when no Persian word decides the direction, and for a
     * negative amount a left-to-right mark before the minus sign, so it stays attached to
     * its number, and a right-to-left mark after the number. That last mark closes the
     * left-to-right run, so a Latin symbol such as «BD» or «CHF» stays on the same side of
     * a negative amount as of a positive one.
     */
    protected static function direct(string $number, string $symbol, bool $isBelowZero): string
    {
        if ($isBelowZero) {
            return self::RIGHT_TO_LEFT_MARK.self::LEFT_TO_RIGHT_MARK.'-'.$number.self::RIGHT_TO_LEFT_MARK.' '.$symbol;
        }

        $text = $number.' '.$symbol;

        return preg_match('/^[^\p{L}]*[\p{Arabic}\p{Hebrew}]/u', $text) === 1
            ? $text
            : self::RIGHT_TO_LEFT_MARK.$text;
    }
}
