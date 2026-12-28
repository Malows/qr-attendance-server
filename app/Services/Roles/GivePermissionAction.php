<?php

namespace App\Services\Roles;

use App\Models\User;
use App\Services\Audit\ActivityLogger;

class GivePermissionAction
{
    public function __construct(
        private ActivityLogger $activityLogger
    ) {}

    public function execute(User $user, string $permission): User
    {
        $user->givePermissionTo($permission);

        $this->activityLogger->log('permission.granted', $user, ['permission' => $permission]);

        return $user->load('roles', 'permissions');
    }
}
