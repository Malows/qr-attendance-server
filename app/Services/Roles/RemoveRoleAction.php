<?php

namespace App\Services\Roles;

use App\Models\User;

class RemoveRoleAction
{
    public function __construct(
        private UserRolePermissionService $service
    ) {}

    public function execute(User $user, string $role): User
    {
        return $this->service->removeRole($user, $role);
    }
}
