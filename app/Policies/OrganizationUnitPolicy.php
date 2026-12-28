<?php

namespace App\Policies;

use App\Models\OrganizationUnit;
use App\Models\User;

class OrganizationUnitPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function view(User $user, OrganizationUnit $organizationUnit): bool
    {
        return $user->isAdministrator();
    }

    public function create(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function update(User $user, OrganizationUnit $organizationUnit): bool
    {
        return $user->isAdministrator();
    }

    public function delete(User $user, OrganizationUnit $organizationUnit): bool
    {
        return $user->isAdministrator();
    }

    public function restore(User $user, OrganizationUnit $organizationUnit): bool
    {
        return $user->isAdministrator();
    }

    public function forceDelete(User $user, OrganizationUnit $organizationUnit): bool
    {
        return $user->isAdministrator();
    }
}
