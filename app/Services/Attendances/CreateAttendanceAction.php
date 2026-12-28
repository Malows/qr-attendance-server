<?php

namespace App\Services\Attendances;

use App\DTOs\Attendances\CreateAttendanceData;
use App\Models\Attendance;

class CreateAttendanceAction
{
    public function execute(CreateAttendanceData $data): Attendance
    {
        $attendance = Attendance::create($data->toArray());

        return $attendance->load(['employee', 'location']);
    }
}
