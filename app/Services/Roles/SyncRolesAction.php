<?php

namespace App\Services\Roles;

use App\Models\User;
use App\Services\Audit\ActivityLogger;

class SyncRolesAction
{
    public function __construct(
        private ActivityLogger $activityLogger
    ) {}

    /**
     * @param  array<int, string>  $roles
     */
    public function execute(User $user, array $roles): User
    {
        $user->syncRoles($roles);

        $this->activityLogger->log('roles.synced', $user, ['roles' => $roles]);

        return $user->load('roles', 'permissions');
    }
}
