<?php

namespace App\Services\Attendances;

use App\Domain\Attendances\AttendanceUnitCoherence;
use App\DTOs\Attendances\CreateAttendanceData;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Location;
use App\Models\User;
use App\Services\Audit\ActivityCauser;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

class CreateAttendanceAction
{
    public function __construct(
        private AttendanceUnitCoherence $unitCoherence,
        private ActivityCauser $activityCauser
    ) {}

    public function execute(User $actor, CreateAttendanceData $data): Attendance
    {
        if (! $actor->can('create', Attendance::class)) {
            throw new AuthorizationException;
        }

        $employee = Employee::find($data->employeeId);
        $location = Location::find($data->locationId);

        if (! $employee) {
            throw ValidationException::withMessages([
                'employee_id' => ['The selected employee does not exist.'],
            ]);
        }

        if (! $location) {
            throw ValidationException::withMessages([
                'location_id' => ['The selected location does not exist.'],
            ]);
        }

        $this->unitCoherence->assertCoherent($employee, $location);

        if (! $actor->isAdministrator()) {
            if ($actor->organization_unit_id === null
                || (string) $actor->organization_unit_id !== (string) $employee->organization_unit_id) {
                throw new AuthorizationException;
            }
        }

        $attributes = [
            ...$data->toArray(),
            'organization_unit_id' => $employee->organization_unit_id,
        ];

        $attendance = $this->activityCauser->execute(
            $actor,
            fn () => Attendance::create($attributes)
        );

        return $attendance->load(['employee', 'location']);
    }
}
