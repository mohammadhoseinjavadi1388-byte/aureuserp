<?php

namespace Webkul\TimeOff\Traits;

use BackedEnum;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Self-service resources in "My Time": each person works only on records of their own
 * employee file, and the check uses the resource's own permissions (for example
 * view_any_time_off_my::time::off) instead of the managers' permissions on the same model.
 */
trait HasOwnEmployeeRecords
{
    /**
     * The resource part of the permission name, for example "my::time::off".
     */
    abstract protected static function getOwnPermissionSubject(): string;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('employee_id', static::getCurrentEmployeeId() ?? 0);
    }

    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        $user = Auth::user();

        $permissionAction = static::getOwnPermissionAction(match (true) {
            $action instanceof BackedEnum => (string) $action->value,
            $action instanceof UnitEnum   => $action->name,
            default                       => $action,
        });

        if (
            ! $user
            || ! $permissionAction
            || ! $user->can($permissionAction.'_time_off_'.static::getOwnPermissionSubject())
        ) {
            return Response::deny();
        }

        if ($record && (int) $record->getAttribute('employee_id') !== static::getCurrentEmployeeId()) {
            return Response::deny();
        }

        return Response::allow();
    }

    protected static function getOwnPermissionAction(string $action): ?string
    {
        return match ($action) {
            'viewAny'   => 'view_any',
            'view'      => 'view',
            'create'    => 'create',
            'update'    => 'update',
            'delete'    => 'delete',
            'deleteAny' => 'delete_any',
            default     => null,
        };
    }

    protected static function getCurrentEmployeeId(): ?int
    {
        $employeeId = Auth::user()?->employee?->id;

        return $employeeId ? (int) $employeeId : null;
    }
}
