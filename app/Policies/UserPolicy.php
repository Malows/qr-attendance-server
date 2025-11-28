<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('view-users', 'api');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, User $model): bool
    {
        // Users can view their own profile or have the view-users permission
        return $user->id === $model->id || $user->hasPermissionTo('view-users', 'api');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create-users', 'api');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, User $model): bool
    {
        // Users can update their own profile or have the edit-users permission
        return $user->id === $model->id || $user->hasPermissionTo('edit-users', 'api');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, User $model): bool
    {
        // Users cannot delete themselves, but can delete others if they have permission
        return $user->id !== $model->id && $user->hasPermissionTo('delete-users', 'api');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, User $model): bool
    {
        return $user->hasPermissionTo('delete-users', 'api');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, User $model): bool
    {
        // Users cannot force delete themselves, but can force delete others if they have permission
        return $user->id !== $model->id && $user->hasPermissionTo('delete-users', 'api');
    }

    /**
     * Determine whether the user can assign roles to the model.
     */
    public function assignRole(User $user, User $model): bool
    {
        // Only administrators can assign roles
        return $user->hasRole('administrator', 'api');
    }

    /**
     * Determine whether the user can remove roles from the model.
     */
    public function removeRole(User $user, User $model): bool
    {
        // Only administrators can remove roles
        return $user->hasRole('administrator', 'api');
    }

    /**
     * Determine whether the user can sync roles for the model.
     */
    public function syncRoles(User $user, User $model): bool
    {
        // Only administrators can sync roles
        return $user->hasRole('administrator', 'api');
    }

    /**
     * Determine whether the user can give permissions to the model.
     */
    public function givePermission(User $user, User $model): bool
    {
        // Only administrators can give permissions
        return $user->hasRole('administrator', 'api');
    }

    /**
     * Determine whether the user can revoke permissions from the model.
     */
    public function revokePermission(User $user, User $model): bool
    {
        // Only administrators can revoke permissions
        return $user->hasRole('administrator', 'api');
    }
}
