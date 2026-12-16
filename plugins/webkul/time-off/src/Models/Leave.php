<?php

namespace Webkul\TimeOff\Models;

use App\Support\JalaliDate;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Throwable;
use Webkul\Chatter\Models\Message;
use Webkul\Chatter\Traits\HasChatter;
use Webkul\Chatter\Traits\HasLogActivity;
use Webkul\Employee\Models\Department;
use Webkul\Employee\Models\Employee;
use Webkul\Field\Traits\HasCustomFields;
use Webkul\Security\Models\User;
use Webkul\Support\Models\Calendar;
use Webkul\Support\Models\Company;
use Webkul\Support\Models\Scopes\CompanyScope;
use Webkul\Support\Traits\BelongsToCompany;
use Webkul\TimeOff\Enums\RequestDateFromPeriod;
use Webkul\TimeOff\Enums\State;
use Webkul\TimeOff\Filament\Clusters\MyTime\Resources\MyTimeOffResource;
use Webkul\TimeOff\Services\LeaveNotifier;

class Leave extends Model
{
    use BelongsToCompany;
    use HasChatter, HasCustomFields, HasFactory, HasLogActivity;

    public const ACTIVITY_PLAN_PLUGIN = 'time-off';

    protected $table = 'time_off_leaves';

    public function getModelTitle(): string
    {
        return __('time-off::models/leave.title');
    }

    protected $fillable = [
        'user_id',
        'manager_id',
        'holiday_status_id',
        'employee_id',
        'employee_company_id',
        'company_id',
        'department_id',
        'calendar_id',
        'meeting_id',
        'first_approver_id',
        'second_approver_id',
        'creator_id',
        'private_name',
        'attachment',
        'state',
        'duration_display',
        'request_date_from_period',
        'request_date_from',
        'request_date_to',
        'notes',
        'request_unit_half',
        'request_unit_hours',
        'date_from',
        'date_to',
        'number_of_days',
        'number_of_hours',
        'request_hour_from',
        'request_hour_to',
    ];

    public function getLogAttributeLabels(): array
    {
        return [
            'user.name'                => __('time-off::models/leave.log-attributes.user'),
            'manger.name'              => __('time-off::models/leave.log-attributes.manager'),
            'holidayStatus.name'       => __('time-off::models/leave.log-attributes.holiday_status'),
            'employee.name'            => __('time-off::models/leave.log-attributes.employee'),
            'employeeCompany.name'     => __('time-off::models/leave.log-attributes.employee_company'),
            'department.name'          => __('time-off::models/leave.log-attributes.department'),
            'calendar.name'            => __('time-off::models/leave.log-attributes.calendar'),
            'firstApprover.name'       => __('time-off::models/leave.log-attributes.first_approver'),
            'lastApprover.name'        => __('time-off::models/leave.log-attributes.last_approver'),
            'private_name'             => __('time-off::models/leave.log-attributes.description'),
            'state'                    => __('time-off::models/leave.log-attributes.state'),
            'duration_display'         => __('time-off::models/leave.log-attributes.duration_display'),
            'request_date_from_period' => __('time-off::models/leave.log-attributes.request_date_from_period'),
            'request_date_from'        => __('time-off::models/leave.log-attributes.request_date_from'),
            'request_date_to'          => __('time-off::models/leave.log-attributes.request_date_to'),
            'notes'                    => __('time-off::models/leave.log-attributes.notes'),
            'request_unit_half'        => __('time-off::models/leave.log-attributes.request_unit_half'),
            'request_unit_hours'       => __('time-off::models/leave.log-attributes.request_unit_hours'),
            'date_from'                => __('time-off::models/leave.log-attributes.date_from'),
            'date_to'                  => __('time-off::models/leave.log-attributes.date_to'),
            'number_of_days'           => __('time-off::models/leave.log-attributes.number_of_days'),
            'number_of_hours'          => __('time-off::models/leave.log-attributes.number_of_hours'),
            'request_hour_from'        => __('time-off::models/leave.log-attributes.request_hour_from'),
            'request_hour_to'          => __('time-off::models/leave.log-attributes.request_hour_to'),
        ];
    }

    protected $casts = [
        'state'                    => State::class,
        'request_date_from_period' => RequestDateFromPeriod::class,
        'request_date_from'        => 'date',
        'date_from'                => 'date',
        'request_unit_half'        => 'boolean',
        'number_of_hours'          => 'decimal:4',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'manager_id');
    }

    public function holidayStatus(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class, 'holiday_status_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function employeeCompany(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'employee_company_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function calendar(): BelongsTo
    {
        return $this->belongsTo(Calendar::class, 'calendar_id');
    }

    public function firstApprover(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'first_approver_id');
    }

    public function secondApprover(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'second_approver_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    /**
     * How a notice names the request, in the reader's language and calendar: whose it is, its
     * type and its days («فروشنده نمونه، مرخصی استحقاقی، 9 دی 1405 تا 12 دی 1405»).
     */
    public function getChatterRecordName(): string
    {
        $from = $this->chatterDay($this->request_date_from ?? $this->date_from);
        $to = $this->chatterDay($this->request_date_to ?? $this->date_to);

        $replace = [
            'employee' => $this->chatterEmployee()?->name ?? '—',
            'type'     => $this->holidayStatus?->name ?? '—',
        ];

        if ($to === null || $to === $from) {
            return __('time-off::models/leave.chatter-record-name.day', [...$replace, 'date' => $from ?? '—']);
        }

        return __('time-off::models/leave.chatter-record-name.range', [...$replace, 'from' => $from ?? '—', 'to' => $to]);
    }

    /**
     * The page a notice about the request opens for a user. The request's own employee reads it
     * in My Time Off, which they may always open; anyone else gets the usual page (null).
     */
    public function getChatterRecordUrlFor(User $user): ?string
    {
        $employeeUserId = $this->chatterEmployee()?->user_id;

        if (! $employeeUserId || (int) $employeeUserId !== (int) $user->getKey()) {
            return null;
        }

        try {
            return MyTimeOffResource::getUrl('view', ['record' => $this]);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    /**
     * The users a follower notice of a change leaves out because they already hear of it. An
     * approved or refused request is announced to its employee in the bell by LeaveNotifier, so
     * the change log of that save is not put in their bell a second time; its mail still goes,
     * as LeaveNotifier sends none. The note that names an approver without an employee record
     * (LeaveApproval, a change notice with no logged change) repeats the change it goes with,
     * so the employee gets it neither in the bell nor by mail.
     *
     * @param  'database'|'mail'  $channel
     * @return array<int, int>
     */
    public function getChatterNoticeSkippedUserIds(Message $message, string $channel = 'database'): array
    {
        if ($message->type !== 'notification' || $message->event !== 'updated') {
            return [];
        }

        $changes = is_array($message->properties) ? $message->properties : [];

        $announcedStates = [State::VALIDATE_TWO->value, State::REFUSE->value];

        $reachesAnnouncedState = $channel === 'database'
            && collect($changes)->contains(fn (mixed $change): bool => is_array($change)
                && ($change['attribute'] ?? null) === 'state'
                && in_array($change['new_value'] ?? null, $announcedStates, true));

        $employeeUserId = ($changes === [] || $reachesAnnouncedState) ? $this->chatterEmployee()?->user_id : null;

        return $employeeUserId ? [(int) $employeeUserId] : [];
    }

    /**
     * The request's employee, whichever company the reader works in.
     */
    protected function chatterEmployee(): ?Employee
    {
        return $this->employee_id
            ? Employee::query()->withoutGlobalScope(CompanyScope::class)->find($this->employee_id)
            : null;
    }

    /**
     * A day of the request as the reader writes it: Jalali in Persian, else the reader's own.
     */
    protected function chatterDay(mixed $date): ?string
    {
        if (blank($date)) {
            return null;
        }

        try {
            $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);
        } catch (Throwable) {
            return (string) $date;
        }

        return JalaliDate::isActive() ? JalaliDate::format($date, 'j F Y') : $date->translatedFormat('j F Y');
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($leave) {
            $authUser = Auth::user();

            $leave->creator_id = $authUser->id;

            $leave->company_id ??= current_company_id();
        });

        static::created(function (self $leave): void {
            LeaveNotifier::stateReached($leave);
        });

        static::updated(function (self $leave): void {
            if ($leave->wasChanged('state')) {
                LeaveNotifier::stateReached($leave);
            }
        });
    }
}
