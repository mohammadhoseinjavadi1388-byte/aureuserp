<?php

namespace Webkul\TimeOff\Services;

use App\Support\JalaliDate;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Traits\Localizable;
use Spatie\Permission\Models\Permission;
use Throwable;
use Webkul\Chatter\Notifications\ChatterDatabaseNotification;
use Webkul\Employee\Models\Employee;
use Webkul\Security\Models\User;
use Webkul\Support\Models\Scopes\CompanyScope;
use Webkul\TimeOff\Enums\State;
use Webkul\TimeOff\Filament\Clusters\Management\Resources\TimeOffResource;
use Webkul\TimeOff\Filament\Clusters\MyTime\Resources\MyTimeOffResource;
use Webkul\TimeOff\Models\Leave;

/**
 * Tells the right people, in the bell, when a time-off request changes state.
 *
 * A new request, or one that waits for its second approval, goes to its approvers: the employee's
 * time-off approver, the user of the employee's manager and the officers the leave type names, or,
 * when the request has none of these, everyone who may approve requests. An approved or refused
 * request goes to the employee. The person who made the change is never told about it. Each person
 * reads the message in their own language.
 */
class LeaveNotifier
{
    use Localizable;

    protected const APPROVE_PERMISSION = 'update_time_off_time::off';

    public static function stateReached(Leave $leave): void
    {
        try {
            (new static)->notify($leave);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    protected function notify(Leave $leave): void
    {
        match ($leave->state) {
            State::CONFIRM      => $this->notifyApprovers($leave, 'submitted'),
            State::VALIDATE_ONE => $this->notifyApprovers($leave, 'second-approval'),
            State::VALIDATE_TWO => $this->notifyEmployee($leave, 'approved', 'heroicon-o-check-circle', 'success'),
            State::REFUSE       => $this->notifyEmployee($leave, 'refused', 'heroicon-o-x-circle', 'danger'),
            default             => null,
        };
    }

    protected function notifyApprovers(Leave $leave, string $event): void
    {
        $employee = $this->employee($leave);

        $url = TimeOffResource::getUrl('view', ['record' => $leave]);

        foreach ($this->approvers($leave, $employee) as $user) {
            $this->send($user, $leave, $employee, $event, 'heroicon-o-inbox-arrow-down', 'warning', $url);
        }
    }

    protected function notifyEmployee(Leave $leave, string $event, string $icon, string $color): void
    {
        $employee = $this->employee($leave);

        $user = $employee?->user_id ? User::query()->find($employee->user_id) : null;

        if (! $user || (int) $user->id === (int) Auth::id()) {
            return;
        }

        $this->send($user, $leave, $employee, $event, $icon, $color, MyTimeOffResource::getUrl('view', ['record' => $leave]));
    }

    /**
     * @return Collection<int, User>
     */
    protected function approvers(Leave $leave, ?Employee $employee): Collection
    {
        $userIds = collect([
            $employee?->leave_manager_id,
            $employee?->parent_id
                ? Employee::query()->withoutGlobalScope(CompanyScope::class)->whereKey($employee->parent_id)->value('user_id')
                : null,
        ]);

        if ($leave->holidayStatus) {
            $userIds = $userIds->merge($leave->holidayStatus->notifiedTimeOffOfficers()->pluck('users.id'));
        }

        $userIds = $userIds->filter()->map(fn ($id): int => (int) $id)->unique();

        if ($userIds->isEmpty() && Permission::query()->where('name', self::APPROVE_PERMISSION)->exists()) {
            $userIds = User::permission(self::APPROVE_PERMISSION)->pluck('id');
        }

        return User::query()
            ->whereIn('id', $userIds->all())
            ->where('is_active', true)
            ->when(Auth::id(), fn ($query, $actorId) => $query->whereKeyNot($actorId))
            ->when($employee?->user_id, fn ($query, $employeeUserId) => $query->whereKeyNot($employeeUserId))
            ->get();
    }

    protected function employee(Leave $leave): ?Employee
    {
        return $leave->employee_id
            ? Employee::query()->withoutGlobalScope(CompanyScope::class)->find($leave->employee_id)
            : null;
    }

    protected function send(User $user, Leave $leave, ?Employee $employee, string $event, string $icon, string $color, string $url): void
    {
        $locale = $this->recipientLocale($user);

        [$title, $body] = $this->withLocale($locale, fn (): array => [
            __('time-off::notifications/leave.'.$event.'.title', [
                'employee' => $employee?->name ?? '—',
            ]),
            __('time-off::notifications/leave.body', [
                'type'     => $leave->holidayStatus?->name ?? '—',
                'from'     => $this->formatDate($leave->request_date_from),
                'to'       => $this->formatDate($leave->request_date_to ?? $leave->request_date_from),
                'duration' => LeaveDuration::describeLeave($leave),
            ]),
        ]);

        $user->notify((new ChatterDatabaseNotification($title, $body, $icon, $color, $url))->locale($locale));
    }

    protected function formatDate(mixed $date): string
    {
        if (blank($date)) {
            return '—';
        }

        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        return JalaliDate::isActive() ? JalaliDate::format($date, 'j F Y') : $date->translatedFormat('j F Y');
    }

    /**
     * The user's own language when it is a supported one, else the language the installation was set
     * up in. The current language is the author's, so it is never used.
     */
    protected function recipientLocale(User $user): string
    {
        $language = $user->language;

        if (is_string($language) && array_key_exists($language, config('app.supported_locales', []))) {
            return $language;
        }

        return (string) (config('app.default_locale') ?: config('app.fallback_locale') ?: 'en');
    }
}
