<?php

namespace App\Services\Attendances;

use App\DTOs\Attendances\CheckOutData;
use App\Exceptions\Attendances\NoOpenAttendanceException;
use App\Models\Attendance;
use App\Models\Employee;
use App\Services\Audit\ActivityCauser;
use Illuminate\Support\Carbon;

class CheckOutAction
{
    public function __construct(
        private ActivityCauser $activityCauser
    ) {}

    public function execute(Employee $employee, CheckOutData $data): Attendance
    {
        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereNull('check_out')
            ->latest('check_in')
            ->first();

        if (! $attendance) {
            throw new NoOpenAttendanceException;
        }

        return $this->activityCauser->execute(
            $employee,
            function () use ($attendance, $data): Attendance {
                $attendance->update([
                    'check_out' => Carbon::now(),
                    'check_out_latitude' => $data->latitude,
                    'check_out_longitude' => $data->longitude,
                    'notes' => $data->notes ?? $attendance->notes,
                ]);

                return $attendance;
            }
        );
    }
}
