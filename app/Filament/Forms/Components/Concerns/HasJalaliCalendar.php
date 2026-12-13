<?php

namespace App\Filament\Forms\Components\Concerns;

use App\Support\JalaliDate;
use Closure;
use DateTimeImmutable;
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

    /**
     * The picker takes a four-digit year, so the first one is 1000 (Gregorian 1621).
     */
    protected const FIRST_JALALI_YEAR = 1000;

    /**
     * The last year before the 33-year leap rule (App\Support\JalaliDate and the picker
     * script) parts from the astronomical calendar: the rule gives 1502 a leap day, ICU's
     * Persian calendar gives it to 1503. Through 1501 the two agree on every day.
     */
    protected const LAST_JALALI_YEAR = 1501;

    protected static ?string $jalaliPickerSrc = null;

    protected bool $hasCustomDefaultDateDisplayFormat = false;

    protected bool $hasCustomDefaultDateTimeDisplayFormat = false;

    protected bool $hasCustomDefaultDateTimeWithSecondsDisplayFormat = false;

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

    public function defaultDateDisplayFormat(string|Closure $format): static
    {
        $this->hasCustomDefaultDateDisplayFormat = true;

        return parent::defaultDateDisplayFormat($format);
    }

    public function defaultDateTimeDisplayFormat(string|Closure $format): static
    {
        $this->hasCustomDefaultDateTimeDisplayFormat = true;

        return parent::defaultDateTimeDisplayFormat($format);
    }

    public function defaultDateTimeWithSecondsDisplayFormat(string|Closure $format): static
    {
        $this->hasCustomDefaultDateTimeWithSecondsDisplayFormat = true;

        return parent::defaultDateTimeWithSecondsDisplayFormat($format);
    }

    /**
     * The numeric Jalali default replaces Filament's own default only. A default the
     * application has set is kept, and is written with Jalali values.
     */
    public function getDefaultDateDisplayFormat(): string
    {
        if ($this->hasCustomDefaultDateDisplayFormat || ! $this->usesJalaliCalendar()) {
            return parent::getDefaultDateDisplayFormat();
        }

        return 'Y/m/d';
    }

    public function getDefaultDateTimeDisplayFormat(): string
    {
        if ($this->hasCustomDefaultDateTimeDisplayFormat || ! $this->usesJalaliCalendar()) {
            return parent::getDefaultDateTimeDisplayFormat();
        }

        return 'Y/m/d H:i';
    }

    public function getDefaultDateTimeWithSecondsDisplayFormat(): string
    {
        if ($this->hasCustomDefaultDateTimeWithSecondsDisplayFormat || ! $this->usesJalaliCalendar()) {
            return parent::getDefaultDateTimeWithSecondsDisplayFormat();
        }

        return 'Y/m/d H:i:s';
    }

    /**
     * A placeholder that is itself an example date, written the way the field shows a date
     * outside Persian (for example "Dec 18, 2025"), is shown as the same day in Jalali, the
     * way the field reads once it is filled. Any other placeholder is left as it is.
     */
    public function getPlaceholder(): ?string
    {
        $placeholder = parent::getPlaceholder();

        if (blank($placeholder) || ! $this->usesJalaliCalendar()) {
            return $placeholder;
        }

        $exampleDate = DateTimeImmutable::createFromFormat('!'.$this->getGregorianDisplayFormat(), $placeholder);
        $parseErrors = DateTimeImmutable::getLastErrors();

        if (($exampleDate === false) || ($parseErrors && ($parseErrors['warning_count'] || $parseErrors['error_count']))) {
            return $placeholder;
        }

        return $this->formatInJalali($exampleDate, $this->getDisplayFormat());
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
            'firstYear' => static::FIRST_JALALI_YEAR,
            'lastYear' => static::LAST_JALALI_YEAR,
            'yearRangeMessage' => __('admin.date-picker.year-range', [
                'first' => static::FIRST_JALALI_YEAR,
                'last' => static::LAST_JALALI_YEAR,
            ]),
        ]);

        return Str::replaceFirst(
            $filamentComponent,
            'x-data="'.static::JALALI_PICKER_ALPINE_COMPONENT.'({ calendar: '.$calendar.',',
            Str::replaceFirst($filamentSrc, 'x-load-src="'.e(static::getJalaliPickerSrc()).'"', $html),
        );
    }

    /**
     * The format the field shows a date in outside Persian: its own display format, or the
     * default Filament would pick for it.
     */
    protected function getGregorianDisplayFormat(): string
    {
        return $this->evaluate($this->displayFormat) ?: match (true) {
            ! $this->hasTime() => parent::getDefaultDateDisplayFormat(),
            $this->hasSeconds() => parent::getDefaultDateTimeWithSecondsDisplayFormat(),
            default => parent::getDefaultDateTimeDisplayFormat(),
        };
    }

    /**
     * Writes a date the way the picker script writes the chosen one: letter by letter of the
     * display format, with the year, month, day and weekday in Jalali and everything else
     * (the time) as it is. Digits stay Latin.
     *
     * @param  string  $format  a PHP date() format
     */
    protected function formatInJalali(DateTimeImmutable $date, string $format): string
    {
        [$year, $month, $day] = JalaliDate::fromGregorian(
            (int) $date->format('Y'),
            (int) $date->format('n'),
            (int) $date->format('j'),
        );

        return preg_replace_callback(
            '/\\\\(.)|[A-Za-z]/su',
            fn (array $token): string => $token[1] ?? match ($token[0]) {
                'Y' => sprintf('%04d', $year),
                'y' => sprintf('%02d', $year % 100),
                'F', 'M' => JalaliDate::MONTHS[$month],
                'm' => sprintf('%02d', $month),
                'n' => (string) $month,
                'd' => sprintf('%02d', $day),
                'j' => (string) $day,
                'l', 'D' => JalaliDate::WEEKDAYS[(int) $date->format('w')],
                default => $date->format($token[0]),
            },
            $format,
        ) ?? $format;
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
