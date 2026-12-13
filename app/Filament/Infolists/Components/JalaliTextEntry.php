<?php

namespace App\Filament\Infolists\Components;

use App\Support\JalaliDate;
use Closure;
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
