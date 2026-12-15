<?php

namespace Webkul\TimeOff\Services;

use Illuminate\Support\Facades\Auth;
use Webkul\Security\Models\User;
use Webkul\TimeOff\Enums\LeaveValidationType;
use Webkul\TimeOff\Enums\State;
use Webkul\TimeOff\Models\Leave;

/**
 * Moves a time-off request through its approval.
 *
 * A request waits in «To Approve». A type that needs both the employee's approver and the time-off
 * officer stops at «Second Approval» after the first approval and records who gave it; the second
 * approval makes it «Approved» and records that approver too. Any other type is approved in one step.
 * A request can be refused while it waits; an approved or refused one offers neither action.
 */
class LeaveApproval
{
    /**
     * Whether the user may approve or refuse the request: the request still waits, and the user holds
     * the managers' update permission on it (never the self-service one of "My Time Off").
     */
    public static function canDecide(Leave $leave, ?User $user = null): bool
    {
        $user ??= Auth::user();

        if (! $user || ! static::isWaiting($leave)) {
            return false;
        }

        return $user->can('update', $leave);
    }

    public static function isWaiting(Leave $leave): bool
    {
        return in_array($leave->state, [State::CONFIRM, State::VALIDATE_ONE], true);
    }

    /**
     * Whether the next approval is the first of two.
     */
    public static function isFirstOfTwo(Leave $leave): bool
    {
        return $leave->state === State::CONFIRM && static::needsTwoApprovals($leave);
    }

    public static function needsTwoApprovals(Leave $leave): bool
    {
        return $leave->holidayStatus?->leave_validation_type === LeaveValidationType::BOTH;
    }

    /**
     * Gives the next approval and returns the state the request reached.
     */
    public static function approve(Leave $leave, ?User $user = null): State
    {
        $user ??= Auth::user();

        $approverId = $user?->employee?->id;

        if (static::isFirstOfTwo($leave)) {
            $leave->update([
                'state'             => State::VALIDATE_ONE,
                'first_approver_id' => $approverId,
            ]);

            return State::VALIDATE_ONE;
        }

        $leave->update([
            'state' => State::VALIDATE_TWO,
            ($leave->state === State::VALIDATE_ONE ? 'second_approver_id' : 'first_approver_id') => $approverId,
        ]);

        return State::VALIDATE_TWO;
    }

    public static function refuse(Leave $leave): void
    {
        $leave->update(['state' => State::REFUSE]);
    }
}
