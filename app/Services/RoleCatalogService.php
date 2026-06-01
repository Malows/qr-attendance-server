<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleCatalogService
{
    public function getRoles(): Collection
    {
        return Role::with('permissions')->get();
    }

    public function getPermissions(): Collection
    {
        return Permission::all();
    }
}
