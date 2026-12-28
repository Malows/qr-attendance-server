<?php

namespace App\Services\Roles;

use App\Models\User;
use App\Services\Audit\ActivityLogger;

class AssignRoleAction
{
    public function __construct(
        private ActivityLogger $activityLogger
    ) {}

    public function execute(User $user, string $role): User
    {
        $user->assignRole($role);

        $this->activityLogger->log('role.assigned', $user, ['role' => $role]);

        return $user->load('roles', 'permissions');
    }
}
