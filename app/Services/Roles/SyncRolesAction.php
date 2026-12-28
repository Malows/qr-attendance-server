<?php

namespace App\Services\Roles;

use App\Models\User;
use App\Services\Audit\ActivityLogger;
use Illuminate\Validation\ValidationException;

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
        if ($user->organization_unit_id === null && collect($roles)->contains(fn (string $role) => $role !== 'administrator')) {
            throw ValidationException::withMessages([
                'organization_unit_id' => ['The organization unit is required for non-administrator users.'],
            ]);
        }

        $user->syncRoles($roles);

        $this->activityLogger->log('roles.synced', $user, ['roles' => $roles]);

        return $user->load('roles', 'permissions');
    }
}
