<?php

namespace App\Services\Roles;

use App\Models\User;

class UserRolePermissionService
{
    public function assignRole(User $user, string $roleName): User
    {
        $user->assignRole($roleName);

        if (function_exists('activity') && app()->bound('config')) {
            activity()
                ->performedOn($user)
                ->withProperties(['role' => $roleName])
                ->log('role.assigned');
        }

        return $user->load('roles', 'permissions');
    }

    public function removeRole(User $user, string $roleName): User
    {
        $user->removeRole($roleName);

        if (function_exists('activity') && app()->bound('config')) {
            activity()
                ->performedOn($user)
                ->withProperties(['role' => $roleName])
                ->log('role.removed');
        }

        return $user->load('roles', 'permissions');
    }

    /**
     * @param  array<int, string>  $roles
     */
    public function syncRoles(User $user, array $roles): User
    {
        $user->syncRoles($roles);

        if (function_exists('activity') && app()->bound('config')) {
            activity()
                ->performedOn($user)
                ->withProperties(['roles' => $roles])
                ->log('roles.synced');
        }

        return $user->load('roles', 'permissions');
    }

    public function givePermission(User $user, string $permissionName): User
    {
        $user->givePermissionTo($permissionName);

        if (function_exists('activity') && app()->bound('config')) {
            activity()
                ->performedOn($user)
                ->withProperties(['permission' => $permissionName])
                ->log('permission.granted');
        }

        return $user->load('roles', 'permissions');
    }

    public function revokePermission(User $user, string $permissionName): User
    {
        $user->revokePermissionTo($permissionName);

        if (function_exists('activity') && app()->bound('config')) {
            activity()
                ->performedOn($user)
                ->withProperties(['permission' => $permissionName])
                ->log('permission.revoked');
        }

        return $user->load('roles', 'permissions');
    }
}
