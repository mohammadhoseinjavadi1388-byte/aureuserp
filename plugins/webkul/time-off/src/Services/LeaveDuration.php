<?php

namespace Webkul\TimeOff\Services;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Webkul\Employee\Models\Calendar;
use Webkul\Employee\Models\Employee;
use Webkul\Support\Models\CalendarAttendance;
use Webkul\Support\Models\CalendarLeave;
use Webkul\Support\Models\Company;
use Webkul\Support\Models\Scopes\CompanyScope;
use Webkul\TimeOff\Models\Leave;

/**
 * Counts and describes the length of a time-off request.
 *
 * A day is a working day when the working calendar that applies to the employee has attendances on
 * that weekday and no public holiday covers it. That calendar is the employee's own, otherwise the one
 * of the employee's company, otherwise the only calendar that belongs to no company. When no calendar
 * applies, the weekend of the country of the employee's company is used instead (Friday in Iran), and
 * the language the installation was set up in decides only when no company has a country. The viewer's interface language never changes the
 * count, so a stored request has the same length whoever filed it or looks at it. Every text this
 * class returns is translated; the digits stay Latin and the Persian font draws them.
 */
class LeaveDuration
{
    /**
     * Carbon's dayOfWeek (0 is Sunday), keyed by the day names stored on calendar attendances.
     *
     * @var array<string, int>
     */
    protected const WEEKDAYS = [
        'sunday'    => CarbonInterface::SUNDAY,
        'monday'    => CarbonInterface::MONDAY,
        'tuesday'   => CarbonInterface::TUESDAY,
        'wednesday' => CarbonInterface::WEDNESDAY,
        'thursday'  => CarbonInterface::THURSDAY,
        'friday'    => CarbonInterface::FRIDAY,
        'saturday'  => CarbonInterface::SATURDAY,
    ];

    /**
     * The usual weekend of the countries where it is not Saturday and Sunday, keyed by ISO country code.
     * A working calendar that applies to the employee always wins over this list.
     *
     * @var array<string, list<int>>
     */
    protected const COUNTRY_WEEKENDS = [
        'IR' => [CarbonInterface::FRIDAY],
        'AF' => [CarbonInterface::THURSDAY, CarbonInterface::FRIDAY],
        'BD' => [CarbonInterface::FRIDAY, CarbonInterface::SATURDAY],
        'BH' => [CarbonInterface::FRIDAY, CarbonInterface::SATURDAY],
        'DZ' => [CarbonInterface::FRIDAY, CarbonInterface::SATURDAY],
        'EG' => [CarbonInterface::FRIDAY, CarbonInterface::SATURDAY],
        'IL' => [CarbonInterface::FRIDAY, CarbonInterface::SATURDAY],
        'IQ' => [CarbonInterface::FRIDAY, CarbonInterface::SATURDAY],
        'JO' => [CarbonInterface::FRIDAY, CarbonInterface::SATURDAY],
        'KW' => [CarbonInterface::FRIDAY, CarbonInterface::SATURDAY],
        'LY' => [CarbonInterface::FRIDAY, CarbonInterface::SATURDAY],
        'MV' => [CarbonInterface::FRIDAY, CarbonInterface::SATURDAY],
        'OM' => [CarbonInterface::FRIDAY, CarbonInterface::SATURDAY],
        'QA' => [CarbonInterface::FRIDAY, CarbonInterface::SATURDAY],
        'SA' => [CarbonInterface::FRIDAY, CarbonInterface::SATURDAY],
        'SD' => [CarbonInterface::FRIDAY, CarbonInterface::SATURDAY],
        'SY' => [CarbonInterface::FRIDAY, CarbonInterface::SATURDAY],
        'YE' => [CarbonInterface::FRIDAY, CarbonInterface::SATURDAY],
    ];

    /**
     * The weekend of the locales whose own countries do not rest on Saturday and Sunday,
     * used when the employee's company has no country.
     *
     * @var array<string, list<int>>
     */
    protected const LOCALE_WEEKENDS = [
        'fa' => [CarbonInterface::FRIDAY],
    ];

    protected const DEFAULT_WEEKEND = [CarbonInterface::SATURDAY, CarbonInterface::SUNDAY];

    /**
     * The weekdays, as Carbon's dayOfWeek, on which the employee works.
     *
     * @return list<int>
     */
    public static function workingWeekdays(?Employee $employee): array
    {
        $calendarId = static::workingCalendarId($employee);

        if ($calendarId) {
            $weekdays = CalendarAttendance::query()
                ->where('calendar_id', $calendarId)
                ->whereNull('display_type')
                ->whereNull('resource_id')
                ->where('day_period', '!=', 'lunch')
                ->pluck('day_of_week')
                ->map(fn ($day): ?int => static::WEEKDAYS[strtolower((string) $day)] ?? null)
                ->filter(fn (?int $day): bool => $day !== null)
                ->unique()
                ->sort()
                ->values()
                ->all();

            if ($weekdays !== []) {
                return $weekdays;
            }
        }

        return array_values(array_diff(array_values(static::WEEKDAYS), static::defaultWeekend($employee)));
    }

    /**
     * The working calendar that applies to the employee: the employee's own; otherwise the active calendar
     * of the employee's company; otherwise the only active calendar that belongs to no company. Null when
     * none of these exists, or when several company-less calendars leave the choice open. The company
     * default is looked up once per company in a request, since a list or a migration asks for it per leave.
     */
    public static function workingCalendarId(?Employee $employee): ?int
    {
        if ($employee?->calendar_id) {
            return (int) $employee->calendar_id;
        }

        $companyId = $employee?->company_id ? (int) $employee->company_id : null;

        return once(fn (): ?int => Calendar::defaultIdForCompany($companyId));
    }

    /**
     * The weekend, as Carbon's dayOfWeek, used when no working calendar applies: the one of the country
     * of the employee's company, or of the first company that has a country when the employee has none,
     * and only when no company has a country, the one of the language the installation was set up in
     * (app.default_locale, which the SetLocale middleware leaves alone), never the viewer's.
     *
     * @return list<int>
     */
    public static function defaultWeekend(?Employee $employee = null): array
    {
        $countryCode = $employee?->company?->country?->code
            ?? Company::query()
                ->withoutGlobalScopes()
                ->whereNotNull('country_id')
                ->orderBy('id')
                ->first()
                ?->country
                ?->code;

        if (filled($countryCode)) {
            return self::COUNTRY_WEEKENDS[strtoupper($countryCode)] ?? self::DEFAULT_WEEKEND;
        }

        return self::LOCALE_WEEKENDS[(string) config('app.default_locale', config('app.locale'))] ?? self::DEFAULT_WEEKEND;
    }

    /**
     * The dates, as Y-m-d keys, that a public holiday of the employee's working calendar or company covers.
     *
     * @return array<string, true>
     */
    public static function publicHolidays(CarbonInterface $start, CarbonInterface $end, ?Employee $employee): array
    {
        $calendarId = static::workingCalendarId($employee);

        $holidays = CalendarLeave::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->where('time_type', 'leave')
            ->whereNull('resource_id')
            ->where('date_from', '<=', $end->format('Y-m-d').' 23:59:59')
            ->where('date_to', '>=', $start->format('Y-m-d'))
            ->where(function (Builder $query) use ($calendarId): void {
                $query->whereNull('calendar_id');

                if ($calendarId) {
                    $query->orWhere('calendar_id', $calendarId);
                }
            })
            ->where(function (Builder $query) use ($employee): void {
                $query->whereNull('company_id');

                if ($employee?->company_id) {
                    $query->orWhere('company_id', $employee->company_id);
                }
            })
            ->get(['date_from', 'date_to']);

        $dates = [];

        foreach ($holidays as $holiday) {
            $day = Carbon::parse($holiday->date_from)->startOfDay();
            $last = Carbon::parse($holiday->date_to)->startOfDay();

            while ($day->lte($last)) {
                $dates[$day->toDateString()] = true;

                $day->addDay();
            }
        }

        return $dates;
    }

    /**
     * The number of working days from the start to the end date, both included.
     */
    public static function countWorkingDays(CarbonInterface $start, CarbonInterface $end, ?Employee $employee = null): int
    {
        $weekdays = static::workingWeekdays($employee);
        $holidays = static::publicHolidays($start, $end, $employee);

        $days = 0;

        $current = Carbon::instance($start)->startOfDay();
        $last = Carbon::instance($end)->startOfDay();

        while ($current->lte($last)) {
            if (in_array($current->dayOfWeek, $weekdays, true) && ! isset($holidays[$current->toDateString()])) {
                $days++;
            }

            $current->addDay();
        }

        return $days;
    }

    /**
     * The number of calendar days from the start to the end date, both included.
     */
    public static function countCalendarDays(CarbonInterface $start, CarbonInterface $end): int
    {
        return (int) Carbon::instance($start)->startOfDay()->diffInDays(Carbon::instance($end)->startOfDay()) + 1;
    }

    /**
     * «2 working days (+ 1 day off)» for a request that is about to be made.
     */
    public static function describe(CarbonInterface $start, CarbonInterface $end, ?Employee $employee = null): string
    {
        $workingDays = static::countWorkingDays($start, $end, $employee);

        return static::describeCounts($workingDays, static::countCalendarDays($start, $end) - $workingDays);
    }

    /**
     * The length of a saved request, read from its stored number of days, so a list needs no extra queries.
     */
    public static function describeLeave(Leave $leave): string
    {
        if ($leave->request_unit_half) {
            return static::halfDay();
        }

        $workingDays = (float) $leave->number_of_days;

        if (! $leave->request_date_from) {
            return static::describeCounts($workingDays, 0);
        }

        $start = Carbon::parse($leave->request_date_from);
        $end = $leave->request_date_to ? Carbon::parse($leave->request_date_to) : $start;

        $daysOff = (int) max(0, static::countCalendarDays($start, $end) - (int) ceil($workingDays));

        return static::describeCounts($workingDays, $daysOff);
    }

    public static function describeCounts(float|int $workingDays, int $daysOff): string
    {
        $working = trans_choice('time-off::services/leave-duration.working-days', $workingDays, [
            'count' => static::formatNumber($workingDays),
        ]);

        if ($daysOff <= 0) {
            return $working;
        }

        return __('time-off::services/leave-duration.working-and-days-off', [
            'working' => $working,
            'off'     => trans_choice('time-off::services/leave-duration.days-off', $daysOff, ['count' => $daysOff]),
        ]);
    }

    public static function halfDay(): string
    {
        return __('time-off::services/leave-duration.half-day');
    }

    /**
     * «26 days» for a stored amount such as 26.0000.
     */
    public static function formatDays(float|int|string|null $days): string
    {
        $days = (float) $days;

        return trans_choice('time-off::services/leave-duration.days', $days, [
            'count' => static::formatNumber($days),
        ]);
    }

    /**
     * A day count without trailing zeros: 26.0000 gives 26 and 2.5000 gives 2.5.
     */
    public static function formatNumber(float|int|string|null $number): string
    {
        $formatted = rtrim(rtrim(number_format((float) $number, 2, '.', ''), '0'), '.');

        return $formatted === '-0' ? '0' : $formatted;
    }
}
