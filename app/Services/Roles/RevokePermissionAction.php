<?php

namespace App\Services\Roles;

use App\Models\User;

class RevokePermissionAction
{
    public function __construct(
        private UserRolePermissionService $service
    ) {}

    public function execute(User $user, string $permission): User
    {
        return $this->service->revokePermission($user, $permission);
    }
}
