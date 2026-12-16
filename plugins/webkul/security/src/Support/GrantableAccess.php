<?php

namespace Webkul\Security\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Webkul\Security\Models\Role;
use Webkul\Security\Models\User;

/**
 * Stops privilege escalation through roles.
 *
 * A person who holds a system role (Admin, super_admin) manages every role and permission.
 * Anyone else, for example the Owner, grants only the permissions they hold themselves,
 * assigns only roles whose permissions they hold, and cannot touch the system roles or
 * the people who hold a role they could not assign.
 */
class GrantableAccess
{
    public static function isUnrestricted(?User $user = null): bool
    {
        $user ??= static::currentUser();

        if (! $user instanceof User) {
            return false;
        }

        return once(fn (): bool => $user->roles->contains(fn (Role $role): bool => $role->isSystemRole()));
    }

    /**
     * The permission names this person may grant, keyed by name, or null when every one is allowed.
     *
     * @return array<string, true>|null
     */
    public static function grantablePermissions(?User $user = null): ?array
    {
        $user ??= static::currentUser();

        if (static::isUnrestricted($user)) {
            return null;
        }

        if (! $user instanceof User) {
            return [];
        }

        return once(fn (): array => $user->getAllPermissions()
            ->pluck('name')
            ->mapWithKeys(fn (string $name): array => [$name => true])
            ->all());
    }

    public static function canGrantPermission(string $permission, ?User $user = null): bool
    {
        $grantable = static::grantablePermissions($user);

        return $grantable === null || isset($grantable[$permission]);
    }

    /**
     * The permissions a role ends up with after a save. A permission changes only when the
     * role form shows it and the editor may grant it. Every other permission keeps the state
     * it had on the role, whatever the request asked for, so saving a role never drops the
     * permissions that have no checkbox (for example those of a resource a setting hides).
     *
     * @param  Collection<int, string>  $requested
     * @param  Collection<int, string>|null  $shownInForm  The permission names the role form offers, or null when it offers every one.
     * @return Collection<int, string>
     */
    public static function resolveRolePermissions(Collection $requested, ?Role $role, ?User $user = null, ?Collection $shownInForm = null): Collection
    {
        $grantable = static::grantablePermissions($user);

        $shown = $shownInForm?->filter(fn (mixed $name): bool => is_string($name))->flip();

        $isEditable = fn (string $name): bool => ($shown === null || $shown->has($name))
            && ($grantable === null || isset($grantable[$name]));

        $kept = $role?->exists
            ? $role->permissions()->pluck('name')->reject($isEditable)
            : collect();

        return $requested
            ->filter(fn (mixed $name): bool => is_string($name) && $isEditable($name))
            ->merge($kept)
            ->unique()
            ->values();
    }

    /**
     * Whether the person may edit or delete this role.
     */
    public static function canManageRole(Role $role, ?User $user = null): bool
    {
        return static::isUnrestricted($user) || ! $role->isSystemRole();
    }

    /**
     * Whether the person may give this role to someone.
     */
    public static function canAssignRole(Role $role, ?User $user = null): bool
    {
        if (static::isUnrestricted($user)) {
            return true;
        }

        if ($role->isSystemRole()) {
            return false;
        }

        $grantable = static::grantablePermissions($user);

        return $role->permissions->every(fn ($permission): bool => isset($grantable[$permission->name]));
    }

    public static function canAssignRoleId(int|string|null $roleId, ?User $user = null): bool
    {
        if (blank($roleId)) {
            return true;
        }

        $role = Role::query()->with('permissions')->find($roleId);

        return $role instanceof Role && static::canAssignRole($role, $user);
    }

    /**
     * The ids of the roles this person may give to someone, or null when every role is allowed.
     *
     * @return list<int>|null
     */
    public static function assignableRoleIds(?User $user = null): ?array
    {
        $user ??= static::currentUser();

        if (static::isUnrestricted($user)) {
            return null;
        }

        return once(fn (): array => Role::query()
            ->with('permissions')
            ->get()
            ->filter(fn (Role $role): bool => static::canAssignRole($role, $user))
            ->map(fn (Role $role): int => (int) $role->getKey())
            ->values()
            ->all());
    }

    /**
     * Whether the person may edit, delete or change the password of this user. A user who holds
     * a role the person could not assign is out of reach, so the Admin account cannot be taken over.
     */
    public static function canManageUser(User $record, ?User $user = null): bool
    {
        if (static::isUnrestricted($user)) {
            return true;
        }

        return $record->roles()->with('permissions')->get()
            ->every(fn (Role $role): bool => static::canAssignRole($role, $user));
    }

    protected static function currentUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }
}
