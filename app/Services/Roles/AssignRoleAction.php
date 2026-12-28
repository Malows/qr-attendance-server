<?php

namespace App\Services\Roles;

use App\Models\User;
use App\Services\Audit\ActivityLogger;
use Illuminate\Validation\ValidationException;

class AssignRoleAction
{
    public function __construct(
        private ActivityLogger $activityLogger
    ) {}

    public function execute(User $user, string $role): User
    {
        if ($role !== 'administrator' && $user->organization_unit_id === null) {
            throw ValidationException::withMessages([
                'organization_unit_id' => ['The organization unit is required for non-administrator users.'],
            ]);
        }

        $user->assignRole($role);

        $this->activityLogger->log('role.assigned', $user, ['role' => $role]);

        return $user->load('roles', 'permissions');
    }
}
