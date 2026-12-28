<?php

namespace App\Services\Roles;

use App\Models\User;
use App\Services\Audit\ActivityLogger;

class RevokePermissionAction
{
    public function __construct(
        private ActivityLogger $activityLogger
    ) {}

    public function execute(User $user, string $permission): User
    {
        $user->revokePermissionTo($permission);

        $this->activityLogger->log('permission.revoked', $user, ['permission' => $permission]);

        return $user->load('roles', 'permissions');
    }
}
