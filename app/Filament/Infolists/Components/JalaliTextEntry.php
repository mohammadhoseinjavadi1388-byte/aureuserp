<?php

namespace App\Filament\Infolists\Components;

use App\Support\JalaliDate;
use Closure;
use DateTimeInterface;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Infolists\Components\TextEntry;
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

    protected static function formatDateState(TextEntry $component, mixed $state, ?Model $relatedRecord, string|Closure|null $format, string|Closure|null $timezone): ?string
    {
        if (blank($state)) {
            return null;
        }

        $parameters = ['state' => $state, 'relatedRecord' => $relatedRecord];

        $date = Carbon::parse($state)
            ->setTimezone($component->evaluate($timezone, $parameters) ?? $component->getTimezone($state, $relatedRecord));

        $format = $component->evaluate($format, $parameters) ?? $component->getContainer()->getDefaultDateDisplayFormat();

        return JalaliDate::isActive()
            ? JalaliDate::format($date, $format)
            : $date->translatedFormat($format);
    }
}
