<?php

namespace App\Services\Roles;

use App\Models\User;
use App\Services\Audit\ActivityLogger;

class RemoveRoleAction
{
    public function __construct(
        private ActivityLogger $activityLogger
    ) {}

    public function execute(User $user, string $role): User
    {
        $user->removeRole($role);

        $this->activityLogger->log('role.removed', $user, ['role' => $role]);

        return $user->load('roles', 'permissions');
    }
}
