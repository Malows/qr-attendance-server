<?php

namespace App\Services\Roles;

use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Role;

class ListRolesAction
{
    public function execute(): Collection
    {
        return Role::with('permissions')->get();
    }
}
