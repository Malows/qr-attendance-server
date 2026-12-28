<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy extends BasePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $this->hasPermission($user, 'view-users');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, User $model): bool
    {
        return $user->id === $model->id || $this->hasPermission($user, 'view-users');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $this->hasPermission($user, 'create-users');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, User $model): bool
    {
        return $user->id === $model->id || $this->hasPermission($user, 'edit-users');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, User $model): bool
    {
        return $user->id !== $model->id && $this->hasPermission($user, 'delete-users');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, User $model): bool
    {
        return $this->hasPermission($user, 'delete-users');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, User $model): bool
    {
        return $user->id !== $model->id && $this->hasPermission($user, 'delete-users');
    }

    /**
     * Determine whether the user can assign roles to the model.
     */
    public function assignRole(User $user, User $model): bool
    {
        return $user->isAdministrator();
    }

    /**
     * Determine whether the user can remove roles from the model.
     */
    public function removeRole(User $user, User $model): bool
    {
        return $user->isAdministrator();
    }

    /**
     * Determine whether the user can sync roles for the model.
     */
    public function syncRoles(User $user, User $model): bool
    {
        return $user->isAdministrator();
    }

    /**
     * Determine whether the user can give permissions to the model.
     */
    public function givePermission(User $user, User $model): bool
    {
        return $user->isAdministrator();
    }

    /**
     * Determine whether the user can revoke permissions from the model.
     */
    public function revokePermission(User $user, User $model): bool
    {
        return $user->isAdministrator();
    }
}
