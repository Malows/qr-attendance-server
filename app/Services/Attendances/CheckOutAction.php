<?php

namespace App\Services\Attendances;

use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Support\Carbon;

class CheckOutAction
{
    /**
     * @param  array{latitude:numeric-string|float|int, longitude:numeric-string|float|int, notes?:string|null}  $data
     */
    public function execute(Employee $employee, array $data): ?Attendance
    {
        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereNull('check_out')
            ->latest('check_in')
            ->first();

        if (! $attendance) {
            return null;
        }

        $attendance->update([
            'check_out' => Carbon::now(),
            'check_out_latitude' => $data['latitude'],
            'check_out_longitude' => $data['longitude'],
            'notes' => $data['notes'] ?? $attendance->notes,
        ]);

        return $attendance;
    }
}
