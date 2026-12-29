<?php

namespace App\Services\Roles;

use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;

class ListRolesAction
{
    public function execute(): Collection
    {
        return Role::with('permissions')->get();
    }
}
