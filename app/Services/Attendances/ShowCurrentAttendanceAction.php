<?php

namespace App\Services\Attendances;

use App\Models\Employee;

class ShowCurrentAttendanceAction
{
    public function __construct(
        private GetCurrentAttendanceAction $getCurrentAttendanceAction
    ) {}

    /**
     * @return array{attendance: null}|\App\Models\Attendance
     */
    public function execute(Employee $employee): mixed
    {
        $attendance = $this->getCurrentAttendanceAction->execute($employee);

        if (! $attendance) {
            return ['attendance' => null];
        }

        return $attendance;
    }
}
