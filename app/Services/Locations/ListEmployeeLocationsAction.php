<?php

namespace App\Services\Locations;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Collection;

class ListEmployeeLocationsAction
{
    public function execute(Employee $employee): Collection
    {
        return $employee->locations()
            ->where('locations.is_active', true)
            ->where('locations.organization_unit_id', $employee->organization_unit_id)
            ->get();
    }
}
