<?php

namespace App\Services\Attendances;

use App\DTOs\Attendances\UpdateAttendanceData;
use App\Models\Attendance;

class UpdateAttendanceAction
{
    public function execute(Attendance $attendance, UpdateAttendanceData $data): Attendance
    {
        $attendance->update($data->toArray());

        return $attendance->load(['employee', 'location']);
    }
}
