<?php

namespace App\Services\Attendances;

use App\DTOs\Attendances\CheckOutData;
use App\Exceptions\Attendances\NoOpenAttendanceException;
use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\CauserResolver;

class CheckOutAction
{
    public function execute(Employee $employee, CheckOutData $data): Attendance
    {
        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereNull('check_out')
            ->latest('check_in')
            ->first();

        if (! $attendance) {
            throw new NoOpenAttendanceException;
        }

        return app(CauserResolver::class)->withCauser(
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
