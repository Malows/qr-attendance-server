<?php

namespace App\Services\Attendances;

use App\Domain\Attendances\AttendanceUnitCoherence;
use App\Domain\Geo\GeofenceCalculator;
use App\DTOs\Attendances\CheckInData;
use App\Exceptions\Attendances\AlreadyCheckedInException;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Location;
use App\Services\Audit\ActivityCauser;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class CheckInAction
{
    public function __construct(
        private GeofenceCalculator $geofence,
        private AttendanceUnitCoherence $unitCoherence,
        private ActivityCauser $activityCauser
    ) {}

    public function execute(Employee $employee, Location $location, CheckInData $data): Attendance
    {
        $this->unitCoherence->assertCoherent($employee, $location);

        if (! $location->is_active
            || ! $employee->hasLocationAccess($location)) {
            throw ValidationException::withMessages([
                'location_id' => ['The selected location is not available for this employee.'],
            ]);
        }

        $openAttendance = Attendance::where('employee_id', $employee->id)
            ->whereNull('check_out')
            ->first();

        if ($openAttendance) {
            throw new AlreadyCheckedInException($openAttendance);
        }

        $isWithinRange = $this->geofence->isWithinRadius(
            $data->latitude,
            $data->longitude,
            (float) $location->latitude,
            (float) $location->longitude,
            (int) $location->radius
        );

        $attendance = $this->activityCauser->execute(
            $employee,
            fn () => Attendance::create([
                'employee_id' => $employee->id,
                'location_id' => $location->id,
                'organization_unit_id' => $employee->organization_unit_id,
                'check_in' => Carbon::now(),
                'check_in_latitude' => $data->latitude,
                'check_in_longitude' => $data->longitude,
                'notes' => $data->notes,
                'is_out_of_radius' => ! $isWithinRange,
            ])
        );

        return $attendance;
    }
}
