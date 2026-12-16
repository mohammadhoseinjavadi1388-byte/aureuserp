<?php

namespace App\Filament\Forms\Components;

use App\Support\JalaliDate;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Exception;
use Illuminate\Contracts\Support\Htmlable;
use Malzariey\FilamentDaterangepickerFilter\Enums\PickerType;

/**
 * The package's date range picker, with a Jalali calendar while the Persian locale is active.
 *
 * Only the screen changes. The calendar shows Jalali months, starts its weeks on Saturday and
 * names everything in Persian, but the field state is written exactly as the package writes
 * it (two Gregorian dates in the field's format, `21/03/2026 - 20/03/2027`), so the pages and
 * widgets that read it are untouched. The presets are the field's own ranges, which
 * Webkul\Support\Filament\Forms\Components\DashboardDateRange already builds from Jalali
 * months, seasons and years.
 *
 * In every other locale, and for the package features the Jalali calendar does not draw
 * (time, month and year pickers, a single date, typed input, disabled dates, a maximum span),
 * the package's own picker is rendered unchanged.
 */
class JalaliDateRangePicker extends AccessibleDateRangePicker
{
    protected const JALALI_VIEW = 'filament.forms.components.jalali-date-range-picker';

    protected const JALALI_SCRIPT_PUBLIC_PATH = 'js/filament/forms/components/jalali-date-range-picker.js';

    protected const SATURDAY = 6;

    /**
     * The same years the Jalali date picker accepts (see Concerns\HasJalaliCalendar): from
     * 1000 to the last year on which the 33-year leap rule and the astronomical calendar agree.
     */
    protected const FIRST_JALALI_YEAR = 1000;

    protected const LAST_JALALI_YEAR = 1501;

    protected static ?string $jalaliScriptSrc = null;

    public function usesJalaliCalendar(): bool
    {
        return JalaliDate::isActive()
            && ($this->getPickerType() === PickerType::DAY)
            && (! $this->getTimePicker())
            && (! $this->getSingleCalendar())
            && (! $this->getAllowInput())
            && blank($this->getDisabledDates())
            && blank($this->getMaxSpan())
            && filled(static::getJalaliScriptSrc());
    }

    public function getView(): string
    {
        return $this->usesJalaliCalendar() ? static::JALALI_VIEW : parent::getView();
    }

    /**
     * Everything the calendar script needs, read once when the field renders.
     *
     * @return array{
     *     id: string,
     *     months: array<int, string>,
     *     weekdays: array<int, string>,
     *     firstDayOfWeek: int,
     *     firstYear: int,
     *     lastYear: int,
     *     displayFormat: string,
     *     separator: string,
     *     ranges: array<string, array<int, string>>,
     *     useRangeLabels: bool,
     *     autoApply: bool,
     *     today: string,
     *     minDate: ?string,
     *     maxDate: ?string,
     *     labels: array<string, string>,
     * }
     */
    public function getJalaliCalendarConfig(): array
    {
        return [
            'id'             => $this->getId(),
            'months'         => array_values(JalaliDate::MONTHS),
            'weekdays'       => array_values(JalaliDate::WEEKDAYS),
            'firstDayOfWeek' => static::SATURDAY,
            'firstYear'      => static::FIRST_JALALI_YEAR,
            'lastYear'       => static::LAST_JALALI_YEAR,
            'displayFormat'  => $this->getDisplayFormat(),
            'separator'      => $this->getRangeSeparator(),
            'ranges'         => $this->getRanges() ?? [],
            'useRangeLabels' => $this->getUseRangeLabels(),
            'autoApply'      => $this->getAutoApply(),
            'today'          => now($this->getTimezone())->toDateString(),
            'minDate'        => $this->toCalendarDate($this->evaluate($this->minDate)),
            'maxDate'        => $this->toCalendarDate($this->evaluate($this->maxDate)),
            'labels'         => [
                'dialog'        => $this->getJalaliDialogLabel(),
                'presets'       => __('support::dashboard-date-range.presets'),
                'previousMonth' => __('support::dashboard-date-range.navigation.previous-month'),
                'nextMonth'     => __('support::dashboard-date-range.navigation.next-month'),
                'pickStart'     => __('support::dashboard-date-range.status.pick-start'),
                'pickEnd'       => __('support::dashboard-date-range.status.pick-end'),
                'range'         => __('support::dashboard-date-range.status.range'),
                'apply'         => __('filament-daterangepicker-filter::message.apply'),
                'cancel'        => __('filament-daterangepicker-filter::message.cancel'),
                'clear'         => __('filament-daterangepicker-filter::message.clear'),
            ],
        ];
    }

    /**
     * The name a screen reader gives the calendar pop-up: the field's label, or a generic one.
     */
    public function getJalaliDialogLabel(): string
    {
        $label = $this->getLabel();

        $label = $label instanceof Htmlable ? html_entity_decode(strip_tags($label->toHtml()), ENT_QUOTES | ENT_HTML5, 'UTF-8') : (string) $label;

        return filled($label) ? $label : __('support::dashboard-date-range.calendar');
    }

    /**
     * The built script's URL, with a version taken from its contents so browsers pick up a
     * rebuild. Null when the script has not been built, which leaves the package's picker in place.
     */
    public static function getJalaliScriptSrc(): ?string
    {
        if (static::$jalaliScriptSrc !== null) {
            return static::$jalaliScriptSrc;
        }

        $path = public_path(static::JALALI_SCRIPT_PUBLIC_PATH);

        if (! is_file($path)) {
            return null;
        }

        return static::$jalaliScriptSrc = asset(static::JALALI_SCRIPT_PUBLIC_PATH).'?v='.substr(md5_file($path), 0, 12);
    }

    /**
     * A minimum or maximum date as `Y-m-d`, the form the calendar script compares.
     */
    protected function toCalendarDate(mixed $date): ?string
    {
        if (blank($date)) {
            return null;
        }

        if ($date instanceof CarbonInterface) {
            return $date->toDateString();
        }

        try {
            return Carbon::parse($date)->toDateString();
        } catch (Exception) {
            return null;
        }
    }
}
