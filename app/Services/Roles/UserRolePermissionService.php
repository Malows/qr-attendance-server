<?php

namespace App\Services\Roles;

use App\Models\User;

class UserRolePermissionService
{
    public function assignRole(User $user, string $roleName): User
    {
        $user->assignRole($roleName);

        return $user->load('roles', 'permissions');
    }

    public function removeRole(User $user, string $roleName): User
    {
        $user->removeRole($roleName);

        return $user->load('roles', 'permissions');
    }

    /**
     * @param  array<int, string>  $roles
     */
    public function syncRoles(User $user, array $roles): User
    {
        $user->syncRoles($roles);

        return $user->load('roles', 'permissions');
    }

    public function givePermission(User $user, string $permissionName): User
    {
        $user->givePermissionTo($permissionName);

        return $user->load('roles', 'permissions');
    }

    public function revokePermission(User $user, string $permissionName): User
    {
        $user->revokePermissionTo($permissionName);

        return $user->load('roles', 'permissions');
    }
}
