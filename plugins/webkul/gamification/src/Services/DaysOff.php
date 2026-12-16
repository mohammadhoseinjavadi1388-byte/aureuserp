<?php

namespace Webkul\Gamification\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Throwable;
use Webkul\Employee\Models\Employee;
use Webkul\PluginManager\Package;
use Webkul\Security\Models\User;
use Webkul\Support\Models\CalendarLeave;
use Webkul\TimeOff\Enums\LeaveValidationType;
use Webkul\TimeOff\Enums\State;
use Webkul\TimeOff\Enums\TimeType;
use Webkul\TimeOff\Models\Leave;
use Webkul\TimeOff\Models\LeaveType;

/**
 * Days a person is away beyond the weekly days off: their own approved leave and the
 * public holidays of their company. Both are read from the time-off plugin, so the list
 * is empty when that plugin is not installed.
 *
 * For the chain such a day is a day off like a weekly one: it neither breaks the chain
 * nor adds to it.
 */
class DaysOff
{
    /**
     * Rows of the time-off plugin are read with one day to spare on both sides,
     * so a date shifted by a time zone still falls inside the window.
     */
    protected const WINDOW_MARGIN_DAYS = 1;

    public function __construct(protected Clock $clock) {}

    /**
     * @return array<string, true> dates (Y-m-d) between the two days, both included
     */
    public function forUser(int $userId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        if ($from->greaterThan($to) || ! Package::isPluginInstalled('time-off')) {
            return [];
        }

        try {
            return $this->approvedLeave($userId, $from, $to) + $this->publicHolidays($userId, $from, $to);
        } catch (Throwable $exception) {
            report($exception);

            return [];
        }
    }

    /**
     * The person's own leave after the last approval. A leave that still waits for its
     * second approval, or was refused, is not a day off. A leave of a type that needs no
     * approval counts as soon as it is entered (the ERP stores it as 'confirm' and nothing
     * ever moves it on), but only from the day it was entered: nobody approved it, so it
     * cannot turn days that were already missed into days off. A leave is the person's when
     * it names their user or their employee record.
     *
     * The rows are the person's own, so the company switcher has no say here. A leave type
     * that was deleted later still says how its leave was approved, so deleted types are read too.
     *
     * @return array<string, true>
     */
    protected function approvedLeave(int $userId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $windowStart = $from->subDays(self::WINDOW_MARGIN_DAYS)->toDateString();
        $windowEnd = $to->addDays(self::WINDOW_MARGIN_DAYS + 1)->toDateString();

        $leaves = Leave::query()
            ->withoutGlobalScopes()
            ->where(fn (Builder $query) => $query
                ->where('user_id', $userId)
                ->orWhereIn('employee_id', $this->employeesOf($userId)->select('id')))
            ->where(fn (Builder $query) => $query
                ->where('state', State::VALIDATE_TWO->value)
                ->orWhere(fn (Builder $query) => $query
                    ->where('state', State::CONFIRM->value)
                    ->whereIn('holiday_status_id', LeaveType::query()
                        ->withoutGlobalScopes()
                        ->where('leave_validation_type', LeaveValidationType::NO_VALIDATION->value)
                        ->select('id'))))
            ->whereRaw('coalesce(date_from, request_date_from) < ?', [$windowEnd])
            ->whereRaw('coalesce(date_to, request_date_to, date_from, request_date_from) >= ?', [$windowStart])
            ->toBase()
            ->get(['state', 'created_at', 'date_from', 'date_to', 'request_date_from', 'request_date_to']);

        $days = [];

        foreach ($leaves as $leave) {
            $start = $leave->date_from ?? $leave->request_date_from;

            $days += $this->daysBetween($start, $leave->date_to ?? $leave->request_date_to ?? $start, $this->firstCountedDay($leave, $from), $to);
        }

        return $days;
    }

    /**
     * The first day a leave may count from. Approved leave counts for every day it covers. A
     * leave nobody approved counts from the day it was entered in the game's time zone.
     */
    protected function firstCountedDay(object $leave, CarbonImmutable $from): CarbonImmutable
    {
        if ($leave->state === State::VALIDATE_TWO->value || blank($leave->created_at)) {
            return $from;
        }

        try {
            $entered = $this->clock->dayOf(CarbonImmutable::parse($leave->created_at, config('app.timezone')))->startOfDay();
        } catch (Throwable) {
            return $from;
        }

        return $entered->greaterThan($from) ? $entered : $from;
    }

    /**
     * Public holidays of the person's own company (the default company on their user record,
     * or the company of their employee record) and holidays that belong to no company. Only
     * rows of the time type 'leave' are public holidays, as in the ERP's own holiday list.
     * Rows tied to a resource are that resource's own time off, not a public holiday. A
     * holiday tied to a working calendar is a day off only for the people on that calendar
     * (the calendar of their employee record); a person with no calendar on record gets
     * every holiday of their company, so no promised holiday is lost.
     *
     * The dates are text columns, so they are read whole and compared here, not in SQL.
     *
     * @return array<string, true>
     */
    protected function publicHolidays(int $userId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $calendarIds = $this->employeesOf($userId)
            ->whereNotNull('calendar_id')
            ->pluck('calendar_id')
            ->all();

        $holidays = CalendarLeave::query()
            ->withoutGlobalScopes()
            ->where('time_type', TimeType::LEAVE->value)
            ->whereNull('resource_id')
            ->where(fn (Builder $query) => $query
                ->whereNull('company_id')
                ->orWhereIn('company_id', User::query()->withoutGlobalScopes()->whereKey($userId)->select('default_company_id'))
                ->orWhereIn('company_id', $this->employeesOf($userId)->select('company_id')))
            ->when($calendarIds !== [], fn (Builder $query) => $query
                ->where(fn (Builder $query) => $query
                    ->whereNull('calendar_id')
                    ->orWhereIn('calendar_id', $calendarIds)))
            ->toBase()
            ->get(['date_from', 'date_to']);

        $days = [];

        foreach ($holidays as $holiday) {
            $days += $this->daysBetween($holiday->date_from, $holiday->date_to ?: $holiday->date_from, $from, $to);
        }

        return $days;
    }

    /**
     * The employee records that belong to the person, in any company.
     */
    protected function employeesOf(int $userId): Builder
    {
        return Employee::query()
            ->withoutGlobalScopes()
            ->where('user_id', $userId);
    }

    /**
     * Every day from the first to the last value, cut to the window.
     *
     * @return array<string, true>
     */
    protected function daysBetween(?string $first, ?string $last, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $start = $this->calendarDay($first);
        $end = $this->calendarDay($last) ?? $start;

        if ($start === null || $end === null) {
            return [];
        }

        $start = max($start, $from->toDateString());
        $end = min($end, $to->toDateString());

        $days = [];

        for ($day = CarbonImmutable::parse($start); $day->toDateString() <= $end; $day = $day->addDay()) {
            $days[$day->toDateString()] = true;
        }

        return $days;
    }

    /**
     * The calendar day (Y-m-d) a stored value stands for.
     *
     * The date pickers of the ERP store a picked day as that day at midnight, with no time
     * zone meant: it is taken as written. A value with a time of day is a real moment, saved
     * in the server's zone, and is moved to the game's zone first.
     */
    protected function calendarDay(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        try {
            $moment = CarbonImmutable::parse($value, config('app.timezone'));
        } catch (Throwable) {
            return null;
        }

        return $moment->format('H:i:s') === '00:00:00'
            ? $moment->toDateString()
            : $this->clock->dayOf($moment)->toDateString();
    }
}
