<?php

namespace App\Services\Attendances;

use App\Models\Attendance;

class ShowAttendanceDetailsAction
{
    public function execute(Attendance $attendance): Attendance
    {
        return $attendance->load(['employee', 'location']);
    }
}
