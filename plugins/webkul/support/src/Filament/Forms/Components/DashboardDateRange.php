<?php

namespace Webkul\Support\Filament\Forms\Components;

use App\Filament\Forms\Components\JalaliDateRangePicker;
use App\Support\JalaliDate;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Exception;
use Filament\Forms\Components\Hidden;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

/**
 * Dashboard filter date range.
 *
 * The picker keeps a single string state (`01/01/2026 - 31/12/2026`), but the widgets
 * read two separate filter keys. The hidden fields below mirror the picked range into
 * those keys so widgets keep working unchanged. A cleared field shows «this year» as its
 * placeholder and the keys go back to this year, the period the dashboards open on.
 *
 * In Persian the periods follow the Jalali calendar: «this month» is the current Jalali
 * month, «this year» starts on 1 Farvardin, and the pop-up is a Jalali calendar. The state
 * itself stays Gregorian, so queries and the widgets read it as before.
 */
class DashboardDateRange
{
    /**
     * @return array<int, Component>
     */
    public static function make(
        string $label,
        string $startKey = 'startDate',
        string $endKey = 'endDate',
        string $name = 'date_range',
    ): array {
        return [
            static::picker($name, 'year')
                ->label($label)
                ->placeholder(__('filament-daterangepicker-filter::message.this_year'))
                ->afterStateHydrated(function ($state, Get $get, Set $set) use ($name, $startKey, $endKey) {
                    if (filled($state)) {
                        return;
                    }

                    $start = static::toDate($get($startKey));
                    $end = static::toDate($get($endKey));

                    if (blank($start) || blank($end)) {
                        return;
                    }

                    $set($name, Carbon::parse($start)->format('d/m/Y').' - '.Carbon::parse($end)->format('d/m/Y'));
                })
                ->afterStateUpdated(function ($state, Set $set) use ($startKey, $endKey) {
                    [$start, $end] = static::split($state);

                    if (blank($start) || blank($end)) {
                        [$start, $end] = array_map(fn (Carbon $date): string => $date->toDateString(), static::period('year'));
                    }

                    $set($startKey, $start);
                    $set($endKey, $end);
                }),

            Hidden::make($startKey)
                ->default(fn (): string => static::period('year')[0]->toDateString()),

            Hidden::make($endKey)
                ->default(fn (): string => static::period('year')[1]->toDateString()),
        ];
    }

    /**
     * A range picker with the presets of {@see ranges()}, opened on the current month or
     * year of the calendar the user reads. A picked preset shows its name in the field. In
     * Persian the pop-up is a Jalali calendar ({@see JalaliDateRangePicker}) and the picked
     * range is also written out in Jalali dates under the field.
     *
     * @param  'month'|'quarter'|'year'  $defaultPeriod
     */
    public static function picker(string $name = 'date_range', string $defaultPeriod = 'year'): JalaliDateRangePicker
    {
        return JalaliDateRangePicker::make($name)
            ->suffixIcon('heroicon-o-calendar')
            ->startDate(fn (): Carbon => static::period($defaultPeriod)[0])
            ->endDate(fn (): Carbon => static::period($defaultPeriod)[1])
            ->ranges(fn (): array => static::ranges())
            ->useRangeLabels()
            ->alwaysShowCalendar()
            ->helperText(fn (mixed $state): ?string => static::jalaliSummary($state))
            ->live();
    }

    /**
     * Selectable presets, matching the ones already used on the General Ledger report. The
     * names come from the translations of the picker and of Filament's query builder.
     *
     * @return array<string, array{0: Carbon, 1: Carbon}>
     */
    public static function ranges(): array
    {
        $yesterday = now()->subDay();

        return [
            __('filament-daterangepicker-filter::message.today')                            => [now()->startOfDay(), now()->endOfDay()],
            __('filament-daterangepicker-filter::message.yesterday')                        => [$yesterday->copy()->startOfDay(), $yesterday->copy()->endOfDay()],
            __('filament-daterangepicker-filter::message.this_month')                       => static::period('month'),
            __('filament-daterangepicker-filter::message.last_month')                       => static::period('month', -1),
            __('filament-query-builder::query-builder.operators.date.presets.this_quarter') => static::period('quarter'),
            __('filament-query-builder::query-builder.operators.date.presets.past_quarter') => static::period('quarter', -1),
            __('filament-daterangepicker-filter::message.this_year')                        => static::period('year'),
            __('filament-daterangepicker-filter::message.last_year')                        => static::period('year', -1),
        ];
    }

    /**
     * The first and last moment of the current month, quarter or year, or of an earlier one
     * for a negative offset. In Persian these are Jalali months, seasons and years; in every
     * other locale Gregorian ones.
     *
     * @param  'month'|'quarter'|'year'  $unit
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function period(string $unit, int $offset = 0): array
    {
        $length = match ($unit) {
            'month'   => 1,
            'quarter' => 3,
            default   => 12,
        };

        if (! JalaliDate::isActive()) {
            $start = match ($unit) {
                'month'   => now()->startOfMonth(),
                'quarter' => now()->startOfQuarter(),
                default   => now()->startOfYear(),
            };

            $start->addMonthsNoOverflow($offset * $length);

            return [$start, $start->copy()->addMonthsNoOverflow($length)->subDay()->endOfDay()];
        }

        $today = now();

        [$year, $month] = JalaliDate::fromGregorian($today->year, $today->month, $today->day);

        $firstMonth = match ($unit) {
            'month'   => $month,
            'quarter' => (intdiv($month - 1, 3) * 3) + 1,
            default   => 1,
        };

        $monthIndex = ($year * 12) + ($firstMonth - 1) + ($offset * $length);

        return [
            static::jalaliMonthStart($monthIndex),
            static::jalaliMonthStart($monthIndex + $length)->subDay()->endOfDay(),
        ];
    }

    /**
     * The first day of the year that holds the date: 1 Farvardin in Persian, 1 January in
     * every other locale. Reports use it to split this year's earnings from earlier ones.
     */
    public static function yearStart(CarbonInterface $date): Carbon
    {
        if (! JalaliDate::isActive()) {
            return Carbon::instance($date)->copy()->startOfYear();
        }

        [$year] = JalaliDate::fromGregorian($date->year, $date->month, $date->day);

        return static::jalaliMonthStart($year * 12);
    }

    /**
     * The picked range in Jalali dates («1 آذر 1405 – 30 آذر 1405»), or null outside Persian.
     */
    public static function jalaliSummary(mixed $state): ?string
    {
        if (! JalaliDate::isActive()) {
            return null;
        }

        [$start, $end] = static::split($state);

        if (blank($start) || blank($end)) {
            return null;
        }

        return JalaliDate::format(Carbon::parse($start), 'j F Y').' – '.JalaliDate::format(Carbon::parse($end), 'j F Y');
    }

    /**
     * Split the picker state into two `Y-m-d` dates, or nulls when it cannot be read.
     *
     * @return array{0: ?string, 1: ?string}
     */
    public static function split(mixed $state): array
    {
        if (is_array($state) && isset($state['startDate'], $state['endDate'])) {
            return [static::toDate($state['startDate']), static::toDate($state['endDate'])];
        }

        if (is_array($state) && count($state) === 2) {
            return [static::toDate($state[0]), static::toDate($state[1])];
        }

        if (is_string($state)) {
            $dates = explode(' - ', $state);

            if (count($dates) === 2) {
                return [static::toDate(trim($dates[0])), static::toDate(trim($dates[1]))];
            }
        }

        return [null, null];
    }

    /**
     * The first day of a Jalali month, counted as months since the start of year 0.
     */
    protected static function jalaliMonthStart(int $monthIndex): Carbon
    {
        [$year, $month, $day] = JalaliDate::toGregorian(intdiv($monthIndex, 12), ($monthIndex % 12) + 1, 1);

        return now()->setDate($year, $month, $day)->startOfDay();
    }

    /**
     * The picker hands back `d/m/Y`, which `Carbon::parse()` would read as `m/d/Y`.
     */
    protected static function toDate(mixed $date): ?string
    {
        if (blank($date)) {
            return null;
        }

        if ($date instanceof Carbon) {
            return $date->toDateString();
        }

        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', (string) $date, $parts)) {
            return "{$parts[3]}-{$parts[2]}-{$parts[1]}";
        }

        try {
            return Carbon::parse($date)->toDateString();
        } catch (Exception) {
            return null;
        }
    }
}
