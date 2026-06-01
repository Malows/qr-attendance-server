<?php

namespace App\Services\Attendances;

use App\Models\Attendance;

class CreateAttendanceAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): Attendance
    {
        $attendance = Attendance::create($data);

        return $attendance->load(['employee', 'location']);
    }
}
