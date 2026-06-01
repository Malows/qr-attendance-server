<?php

namespace App\Services\Attendances;

use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Collection;

class ListEmployeeAttendancesAction
{
    /**
     * @param  array{start_date?:string, end_date?:string, location_id?:int}  $filters
     */
    public function execute(Employee $employee, array $filters = []): Collection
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

        return $query->with('location')
            ->orderBy('check_in', 'desc')
            ->get();
    }
}
