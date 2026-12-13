<?php

namespace App\Filament\Forms\Components\Concerns;

use App\Support\JalaliDate;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Support\Js;
use Illuminate\Support\Str;

/**
 * Makes a date picker show and pick dates in the Jalali calendar while the Persian
 * locale is active. Only the screen changes: the field keeps its Gregorian state, in the
 * format it already uses, so validation, saved values, filters and reports are untouched.
 *
 * In the Persian locale a field with a date is never native (a browser's own date input is
 * always Gregorian). It renders Filament's markup as it is and swaps the script that drives
 * it for the Jalali one (resources/js/filament/forms/components/jalali-date-time-picker.js).
 * In every other locale, and for time-only fields, everything is left to Filament.
 */
trait HasJalaliCalendar
{
    protected const JALALI_PICKER_PUBLIC_PATH = 'js/filament/forms/components/jalali-date-time-picker.js';

    protected const JALALI_PICKER_ALPINE_COMPONENT = 'jalaliDateTimePickerFormComponent';

    protected const SATURDAY = 6;

    protected static ?string $jalaliPickerSrc = null;

    public function usesJalaliCalendar(): bool
    {
        return JalaliDate::isActive()
            && $this->hasDate()
            && filled(static::getJalaliPickerSrc());
    }

    public function isNative(): bool
    {
        return (! $this->usesJalaliCalendar()) && parent::isNative();
    }

    public function getFirstDayOfWeek(): int
    {
        return $this->usesJalaliCalendar() ? static::SATURDAY : parent::getFirstDayOfWeek();
    }

    public function getDefaultDateDisplayFormat(): string
    {
        return $this->usesJalaliCalendar() ? 'Y/m/d' : parent::getDefaultDateDisplayFormat();
    }

    public function getDefaultDateTimeDisplayFormat(): string
    {
        return $this->usesJalaliCalendar() ? 'Y/m/d H:i' : parent::getDefaultDateTimeDisplayFormat();
    }

    public function getDefaultDateTimeWithSecondsDisplayFormat(): string
    {
        return $this->usesJalaliCalendar() ? 'Y/m/d H:i:s' : parent::getDefaultDateTimeWithSecondsDisplayFormat();
    }

    /**
     * Filament's markup is reused as rendered; only the Alpine component behind it changes.
     * The component gets its own name because Alpine loads a script once per component name,
     * and both pickers can meet in one browser session when the language is switched.
     * If Filament ever renders something else here, the field stays a working Gregorian picker.
     */
    public function toEmbeddedHtml(): string
    {
        $html = parent::toEmbeddedHtml();

        if (! $this->usesJalaliCalendar()) {
            return $html;
        }

        $filamentSrc = 'x-load-src="'.e(FilamentAsset::getAlpineComponentSrc('date-time-picker', 'filament/forms')).'"';
        $filamentComponent = 'x-data="dateTimePickerFormComponent({';

        if (! Str::contains($html, $filamentSrc) || ! Str::contains($html, $filamentComponent)) {
            return $html;
        }

        $calendar = Js::from([
            'months' => array_values(JalaliDate::MONTHS),
            'weekdays' => array_values(JalaliDate::WEEKDAYS),
        ]);

        return Str::replaceFirst(
            $filamentComponent,
            'x-data="'.static::JALALI_PICKER_ALPINE_COMPONENT.'({ calendar: '.$calendar.',',
            Str::replaceFirst($filamentSrc, 'x-load-src="'.e(static::getJalaliPickerSrc()).'"', $html),
        );
    }

    /**
     * The built script's URL, with a version taken from its contents so browsers pick up a
     * rebuild. Null when the script has not been built, which leaves Filament's picker in place.
     */
    protected static function getJalaliPickerSrc(): ?string
    {
        if (static::$jalaliPickerSrc !== null) {
            return static::$jalaliPickerSrc;
        }

        $path = public_path(static::JALALI_PICKER_PUBLIC_PATH);

        if (! is_file($path)) {
            return null;
        }

        return static::$jalaliPickerSrc = asset(static::JALALI_PICKER_PUBLIC_PATH).'?v='.substr(md5_file($path), 0, 12);
    }
}
