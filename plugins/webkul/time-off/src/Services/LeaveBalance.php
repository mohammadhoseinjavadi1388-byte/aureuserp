<?php

namespace Webkul\TimeOff\Services;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Webkul\TimeOff\Enums\State;
use Webkul\TimeOff\Models\Leave;
use Webkul\TimeOff\Models\LeaveAllocation;

/**
 * The time-off balance of one employee for one time-off type over a span of days.
 *
 * An approved allocation counts when it is valid on every day of the span: it starts on or before
 * the first day and has no end date or ends on or after the last day. This follows the allocation's
 * own validity dates, so an allocation that runs from 1 Farvardin to 29 Esfand counts for the whole
 * Persian year. Requests that start inside the counted allocations, and are not refused, use them up.
 */
class LeaveBalance
{
    /**
     * @return array{allocated: float, taken: float, available: float, has_allocation: bool, valid_until: ?CarbonInterface}
     */
    public static function between(?int $employeeId, int $leaveTypeId, CarbonInterface $start, CarbonInterface $end, ?int $excludeLeaveId = null): array
    {
        $balance = [
            'allocated'      => 0.0,
            'taken'          => 0.0,
            'available'      => 0.0,
            'has_allocation' => false,
            'valid_until'    => null,
        ];

        if (! $employeeId) {
            return $balance;
        }

        $allocations = LeaveAllocation::query()
            ->where('employee_id', $employeeId)
            ->where('holiday_status_id', $leaveTypeId)
            ->where('state', State::VALIDATE_TWO->value)
            ->whereDate('date_from', '<=', $start->toDateString())
            ->where(function (Builder $query) use ($end): void {
                $query->whereNull('date_to')
                    ->orWhereDate('date_to', '>=', $end->toDateString());
            })
            ->get(['number_of_days', 'date_from', 'date_to']);

        if ($allocations->isEmpty()) {
            return $balance;
        }

        $hasOpenEnd = $allocations->contains(fn (LeaveAllocation $allocation): bool => $allocation->date_to === null);

        $windowStart = Carbon::parse($allocations->min('date_from'));
        $windowEnd = $hasOpenEnd ? null : Carbon::parse($allocations->max('date_to'));

        $taken = (float) Leave::query()
            ->where('employee_id', $employeeId)
            ->where('holiday_status_id', $leaveTypeId)
            ->where('state', '!=', State::REFUSE->value)
            ->when($excludeLeaveId, fn (Builder $query) => $query->where('id', '!=', $excludeLeaveId))
            ->whereDate('request_date_from', '>=', $windowStart->toDateString())
            ->when($windowEnd, fn (Builder $query) => $query->whereDate('request_date_from', '<=', $windowEnd->toDateString()))
            ->sum('number_of_days');

        $allocated = (float) $allocations->sum('number_of_days');

        return [
            'allocated'      => $allocated,
            'taken'          => $taken,
            'available'      => $allocated - $taken,
            'has_allocation' => true,
            'valid_until'    => $windowEnd,
        ];
    }
}
