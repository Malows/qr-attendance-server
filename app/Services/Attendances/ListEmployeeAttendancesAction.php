<?php

namespace App\Services\Attendances;

use App\Models\Employee;
use App\Services\Attendances\Queries\EmployeeAttendancesQuery;
use Illuminate\Database\Eloquent\Collection;

class ListEmployeeAttendancesAction
{
    public function __construct(
        private EmployeeAttendancesQuery $query
    ) {}

    /**
     * @param  array{start_date?:string, end_date?:string, location_id?:int}  $filters
     */
    public function execute(Employee $employee, array $filters = []): Collection
    {
        $query = $this->query->build($employee, $filters);

        return $query->with('location')
            ->orderBy('check_in', 'desc')
            ->get();
    }
}
