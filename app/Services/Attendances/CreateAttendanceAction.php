<?php

namespace App\Services\Attendances;

use App\DTOs\Attendances\AttendanceData;
use App\Models\Attendance;

class CreateAttendanceAction
{
    public function execute(AttendanceData $data): Attendance
    {
        $attendance = Attendance::create($data->toArray());

        return $attendance->load(['employee', 'location']);
    }
}
