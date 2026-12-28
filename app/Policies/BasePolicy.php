<?php

namespace App\Policies;

use App\Models\User;

abstract class BasePolicy
{
    protected function hasPermission(User $user, string $permission): bool
    {
        return $user->isAdministrator() || $user->hasPermissionTo($permission, 'api');
    }

    protected function owns(User $user, int $ownerId): bool
    {
        return $user->id === $ownerId;
    }

    protected function canAccessResource(User $user, string $permission, int $ownerId): bool
    {
        if ($user->isAdministrator()) {
            return true;
        }

        return $this->owns($user, $ownerId) && $user->hasPermissionTo($permission, 'api');
    }
}
