<?php

namespace App\Services\Attendances;

use App\Models\Attendance;
use App\Models\Employee;

class GetCurrentAttendanceAction
{
    public function execute(Employee $employee): ?Attendance
    {
        return Attendance::where('employee_id', $employee->id)
            ->whereNull('check_out')
            ->with('location')
            ->first();
    }
}
