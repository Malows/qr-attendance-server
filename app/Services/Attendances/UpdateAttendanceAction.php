<?php

namespace App\Services\Attendances;

use App\DTOs\Attendances\AttendanceData;
use App\Models\Attendance;

class UpdateAttendanceAction
{
    public function execute(Attendance $attendance, AttendanceData $data): Attendance
    {
        $attendance->update($data->toArray());

        return $attendance->load(['employee', 'location']);
    }
}
