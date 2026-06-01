<?php

namespace App\Services\Attendances;

use App\Exceptions\Attendances\AlreadyCheckedInException;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Location;
use Illuminate\Support\Carbon;

class CheckInAction
{
    /**
     * @param  array{latitude:numeric-string|float|int, longitude:numeric-string|float|int, notes?:string|null}  $data
     */
    public function execute(Employee $employee, Location $location, array $data): Attendance
    {
        $openAttendance = Attendance::where('employee_id', $employee->id)
            ->whereNull('check_out')
            ->first();

        if ($openAttendance) {
            throw new AlreadyCheckedInException($openAttendance);
        }

        $isWithinRange = $location->isWithinRange((float) $data['latitude'], (float) $data['longitude']);

        return Attendance::create([
            'employee_id' => $employee->id,
            'location_id' => $location->id,
            'check_in' => Carbon::now(),
            'check_in_latitude' => $data['latitude'],
            'check_in_longitude' => $data['longitude'],
            'notes' => $data['notes'] ?? null,
            'is_out_of_radius' => ! $isWithinRange,
        ]);
    }
}
