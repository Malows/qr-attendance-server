<?php

namespace App\Services\Roles;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Collection;

class ListPermissionsAction
{
    public function execute(): Collection
    {
        return Permission::all();
    }
}
