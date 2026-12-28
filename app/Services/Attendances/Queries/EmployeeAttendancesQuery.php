<?php

namespace App\Services\Attendances\Queries;

use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Builder;

class EmployeeAttendancesQuery
{
    /**
     * @param  array{start_date?:string, end_date?:string, location_id?:int}  $filters
     */
    public function build(Employee $employee, array $filters = []): Builder
    {
        $query = Attendance::query()->where('employee_id', $employee->id);

        if (! empty($filters['start_date'])) {
            $query->whereDate('check_in', '>=', $filters['start_date']);
        }

        if (! empty($filters['end_date'])) {
            $query->whereDate('check_in', '<=', $filters['end_date']);
        }

        if (! empty($filters['location_id'])) {
            $query->where('location_id', $filters['location_id']);
        }

        return $query;
    }
}
