<?php

namespace App\Services\Roles;

use App\Models\User;

class SyncRolesAction
{
    public function __construct(
        private UserRolePermissionService $service
    ) {}

    /**
     * @param  array<int, string>  $roles
     */
    public function execute(User $user, array $roles): User
    {
        return $this->service->syncRoles($user, $roles);
    }
}
