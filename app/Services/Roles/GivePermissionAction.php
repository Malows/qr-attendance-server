<?php

namespace App\Services\Roles;

use App\Models\User;

class GivePermissionAction
{
    public function __construct(
        private UserRolePermissionService $service
    ) {}

    public function execute(User $user, string $permission): User
    {
        return $this->service->givePermission($user, $permission);
    }
}
