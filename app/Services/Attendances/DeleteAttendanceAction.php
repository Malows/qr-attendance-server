<?php

namespace App\Services\Attendances;

use App\Models\Attendance;

class DeleteAttendanceAction
{
    public function execute(Attendance $attendance): void
    {
        $attendance->delete();
    }
}
