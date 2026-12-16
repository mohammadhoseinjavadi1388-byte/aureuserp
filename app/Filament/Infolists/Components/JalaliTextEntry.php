<?php

namespace App\Filament\Infolists\Components;

use App\Support\JalaliDate;
use App\Support\PersianMoney;
use BackedEnum;
use Closure;
use DateTimeInterface;
use Filament\Infolists\Components\TextEntry;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Bound in place of Filament's TextEntry (see AppServiceProvider), so every date()
 * and dateTime() entry shows a Jalali date in the Persian locale.
 */
class JalaliTextEntry extends TextEntry
{
    public function date(string|Closure|null $format = null, string|Closure|null $timezone = null): static
    {
        $this->isDate = true;

        $this->formatStateUsing(static function (TextEntry $component, $state, ?Model $relatedRecord) use ($format, $timezone): ?string {
            return static::formatDateState($component, $state, $relatedRecord, $format, $timezone);
        });

        return $this;
    }

    public function dateTooltip(string|Closure|null $format = null, string|Closure|null $timezone = null): static
    {
        $this->tooltip(static function (TextEntry $component, mixed $state, ?Model $relatedRecord) use ($format, $timezone): ?string {
            return static::formatDateState($component, $state, $relatedRecord, $format, $timezone);
        });

        return $this;
    }

    /**
     * In the Persian locale every money entry is written one way: the number, then the
     * currency's own symbol, with the decimal places of the currency record (PersianMoney).
     * Filament's own closure stays in charge for every other locale, and for an entry that
     * asks for a locale of its own.
     */
    public function money(string|BackedEnum|Closure|null $currency = null, int|Closure $divideBy = 0, string|BackedEnum|Closure|null $locale = null, int|Closure|null $decimalPlaces = null): static
    {
        parent::money($currency, $divideBy, $locale, $decimalPlaces);

        $formatAsBefore = $this->formatStateUsing;

        $this->formatStateUsing(static function (TextEntry $component, $state, ?Model $relatedRecord) use ($currency, $divideBy, $locale, $decimalPlaces, $formatAsBefore): mixed {
            $parameters = ['state' => $state, 'relatedRecord' => $relatedRecord];

            if (! PersianMoney::isActive() || blank($state) || ! is_numeric($state) || $component->evaluate($locale, $parameters) !== null) {
                return $component->evaluate($formatAsBefore, $parameters);
            }

            $currency = $component->evaluate($currency, $parameters) ?? $component->getContainer()->getDefaultCurrency();

            if ($divideBy = $component->evaluate($divideBy, $parameters)) {
                $state /= $divideBy;
            }

            return PersianMoney::format(
                $state,
                $currency instanceof BackedEnum ? (string) $currency->value : $currency,
                $component->evaluate($decimalPlaces, $parameters),
            );
        });

        return $this;
    }

    /**
     * An entry that shows a date attribute without asking for a format would print the
     * raw Gregorian value. In the Persian locale it is shown as a Jalali date instead, with
     * the time only when the value carries one.
     */
    public function formatState(mixed $state, ?Model $relatedRecord = null): mixed
    {
        if (! ($state instanceof DateTimeInterface) || $this->hasStateFormatting() || ! JalaliDate::isActive()) {
            return parent::formatState($state, $relatedRecord);
        }

        $date = Carbon::instance($state);
        $hasTime = $date->format('H:i:s') !== '00:00:00';

        if ($hasTime) {
            $date = $date->setTimezone(FilamentTimezone::get());
        }

        return JalaliDate::format($date, $hasTime
            ? $this->getContainer()->getDefaultDateTimeDisplayFormat()
            : $this->getContainer()->getDefaultDateDisplayFormat());
    }

    /**
     * Filament's table column has this check and its infolist entry does not, so it is
     * repeated here. True when the entry was given any formatting of its own.
     */
    public function hasStateFormatting(): bool
    {
        return $this->formatStateUsing !== null
            || $this->characterLimit !== null
            || $this->wordLimit !== null
            || $this->prefix !== null
            || $this->suffix !== null
            || $this->isHtml !== false
            || $this->isMarkdown !== false
            || $this->isMoney
            || $this->isDate
            || $this->isDateTime
            || $this->isNumeric
            || $this->isTime;
    }

    protected static function formatDateState(TextEntry $component, mixed $state, ?Model $relatedRecord, string|Closure|null $format, string|Closure|null $timezone): ?string
    {
        if (blank($state)) {
            return null;
        }

        $parameters = ['state' => $state, 'relatedRecord' => $relatedRecord];

        $date = Carbon::parse($state);

        $date = $date->setTimezone($component->evaluate($timezone, $parameters) ?? static::defaultTimezone($component, $date, $state, $relatedRecord));

        $format = $component->evaluate($format, $parameters) ?? $component->getContainer()->getDefaultDateDisplayFormat();

        return JalaliDate::isActive()
            ? JalaliDate::format($date, $format)
            : $date->translatedFormat($format);
    }

    /**
     * Filament reads date() in the application zone (UTC) and dateTime() in the display zone.
     * A date() whose stored value carries a time of day is a moment (a deadline picked in
     * Tehran is stored as the evening before in UTC), so it is read in the display zone too
     * and shows the day that was picked. A plain date is stored at midnight and stays in the
     * application zone, so it never moves a day. time() and a zone of the component's own are kept.
     */
    protected static function defaultTimezone(TextEntry $component, Carbon $date, mixed $state, ?Model $relatedRecord): string
    {
        $timezone = $component->getTimezone($state, $relatedRecord);

        if ($component->isDateTime() || $component->isTime() || ($timezone !== config('app.timezone'))) {
            return $timezone;
        }

        if ($date->avoidMutation()->setTimezone($timezone)->format('H:i:s') === '00:00:00') {
            return $timezone;
        }

        return FilamentTimezone::get();
    }
}
