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
 *
 * An approver is stored as an employee. A user who has no employee record is still named: the
 * chatter of the request says who gave the approval, and approverName() reads it back from the log.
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

            static::recordApproverWithoutEmployee($leave, $user, $approverId, State::VALIDATE_ONE);

            return State::VALIDATE_ONE;
        }

        $leave->update([
            'state' => State::VALIDATE_TWO,
            ($leave->state === State::VALIDATE_ONE ? 'second_approver_id' : 'first_approver_id') => $approverId,
        ]);

        static::recordApproverWithoutEmployee($leave, $user, $approverId, State::VALIDATE_TWO);

        return State::VALIDATE_TWO;
    }

    /**
     * The name of whoever gave the first or the second approval: the approver employee stored on the
     * request, otherwise the user the change log of the request names. The first approval moved the
     * request out of «To Approve», the second from «Second Approval» to «Approved». The log is read only
     * for a step the request has passed and that has no stored employee, also for older requests.
     *
     * @param  'first'|'second'  $step
     */
    public static function approverName(Leave $leave, string $step): ?string
    {
        $employeeName = $step === 'second' ? $leave->secondApprover?->name : $leave->firstApprover?->name;

        if (filled($employeeName)) {
            return $employeeName;
        }

        $passed = $step === 'second'
            ? [State::VALIDATE_TWO]
            : [State::VALIDATE_ONE, State::VALIDATE_TWO];

        if (! in_array($leave->state, $passed, true)) {
            return null;
        }

        [$from, $to] = $step === 'second'
            ? [[State::VALIDATE_ONE->value], [State::VALIDATE_TWO->value]]
            : [[State::CONFIRM->value], [State::VALIDATE_ONE->value, State::VALIDATE_TWO->value]];

        $message = $leave->messages()
            ->where('event', 'updated')
            ->whereNotNull('causer_id')
            ->with('causer')
            ->get()
            ->first(fn ($message): bool => collect(is_array($message->properties) ? $message->properties : [])
                ->contains(fn ($change): bool => is_array($change)
                    && ($change['attribute'] ?? null) === 'state'
                    && in_array($change['old_value'] ?? null, $from, true)
                    && in_array($change['new_value'] ?? null, $to, true)));

        return $message?->causer?->name;
    }

    /**
     * An approver without an employee record cannot be stored on the request, so its chatter names the
     * user who gave the approval.
     */
    protected static function recordApproverWithoutEmployee(Leave $leave, ?User $user, ?int $approverId, State $reached): void
    {
        if ($approverId || ! $user) {
            return;
        }

        $leave->addMessage([
            'type'        => 'notification',
            'event'       => 'updated',
            'log_name'    => 'default',
            'causer_type' => $user->getMorphClass(),
            'causer_id'   => $user->getKey(),
            'body'        => __('time-off::services/leave-approval.chatter.'.($reached === State::VALIDATE_ONE ? 'first-approval' : 'approval'), [
                'name' => $user->name,
            ]),
        ]);
    }

    public static function refuse(Leave $leave): void
    {
        $leave->update(['state' => State::REFUSE]);
    }
}
