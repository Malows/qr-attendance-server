<?php

namespace App\Policies;

use App\Models\User;

abstract class BasePolicy
{
    protected function hasPermission(User $user, string $permission): bool
    {
        return $user->isAdministrator() || $user->hasPermissionTo($permission, 'api');
    }

    protected function belongsToSameOrganizationUnit(User $user, ?int $organizationUnitId): bool
    {
        return $organizationUnitId !== null
            && $user->organization_unit_id !== null
            && (int) $user->organization_unit_id === $organizationUnitId;
    }

    protected function canAccessResource(User $user, string $permission, ?int $organizationUnitId): bool
    {
        if ($user->isAdministrator()) {
            return true;
        }

        return $this->belongsToSameOrganizationUnit($user, $organizationUnitId)
            && $user->hasPermissionTo($permission, 'api');
    }
}
