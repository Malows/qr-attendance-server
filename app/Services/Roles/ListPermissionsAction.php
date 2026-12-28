<?php

namespace App\Services\Roles;

use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Permission;

class ListPermissionsAction
{
    public function execute(): Collection
    {
        return Permission::all();
    }
}
