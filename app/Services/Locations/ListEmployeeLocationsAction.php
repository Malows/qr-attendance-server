<?php

namespace App\Services\Locations;

use App\Models\Employee;
use App\Models\Location;
use Illuminate\Database\Eloquent\Collection;

class ListEmployeeLocationsAction
{
    public function execute(Employee $employee): Collection
    {
        return Location::query()
            ->where('user_id', $employee->user_id)
            ->where('is_active', true)
            ->get();
    }
}
