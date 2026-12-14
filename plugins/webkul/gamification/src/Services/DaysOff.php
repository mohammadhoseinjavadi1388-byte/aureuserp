<?php

namespace Webkul\Gamification\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Throwable;
use Webkul\Employee\Models\Employee;
use Webkul\PluginManager\Package;
use Webkul\Security\Models\User;
use Webkul\Support\Models\CalendarLeave;
use Webkul\TimeOff\Enums\State;
use Webkul\TimeOff\Models\Leave;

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
     * second approval, or was refused, is not a day off. A leave is the person's when it
     * names their user or their employee record.
     *
     * The rows are the person's own, so the company switcher has no say here.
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
            ->where('state', State::VALIDATE_TWO->value)
            ->whereRaw('coalesce(date_from, request_date_from) < ?', [$windowEnd])
            ->whereRaw('coalesce(date_to, request_date_to, date_from, request_date_from) >= ?', [$windowStart])
            ->toBase()
            ->get(['date_from', 'date_to', 'request_date_from', 'request_date_to']);

        $days = [];

        foreach ($leaves as $leave) {
            $start = $leave->date_from ?? $leave->request_date_from;

            $days += $this->daysBetween($start, $leave->date_to ?? $leave->request_date_to ?? $start, $from, $to);
        }

        return $days;
    }

    /**
     * Public holidays of the person's own company (the default company on their user record,
     * or the company of their employee record) and holidays that belong to no company. Rows
     * tied to a resource are that resource's own time off, not a public holiday.
     *
     * The dates are text columns, so they are read whole and compared here, not in SQL.
     *
     * @return array<string, true>
     */
    protected function publicHolidays(int $userId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $holidays = CalendarLeave::query()
            ->withoutGlobalScopes()
            ->whereNull('resource_id')
            ->where(fn (Builder $query) => $query
                ->whereNull('company_id')
                ->orWhereIn('company_id', User::query()->withoutGlobalScopes()->whereKey($userId)->select('default_company_id'))
                ->orWhereIn('company_id', $this->employeesOf($userId)->select('company_id')))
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
