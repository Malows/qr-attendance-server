<?php

namespace App\Services\Attendances;

use App\DTOs\Attendances\CreateAttendanceData;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Location;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Support\CauserResolver;

class CreateAttendanceAction
{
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

        if ((int) $employee->organization_unit_id !== (int) $location->organization_unit_id) {
            throw ValidationException::withMessages([
                'location_id' => ['The selected location must belong to the same organization unit as the employee.'],
            ]);
        }

        if (! $actor->isAdministrator()) {
            if ($actor->organization_unit_id === null
                || (int) $actor->organization_unit_id !== (int) $employee->organization_unit_id) {
                throw new AuthorizationException;
            }
        }

        $attributes = [
            ...$data->toArray(),
            'organization_unit_id' => $employee->organization_unit_id,
        ];

        $attendance = app(CauserResolver::class)->withCauser(
            $actor,
            fn () => Attendance::create($attributes)
        );

        return $attendance->load(['employee', 'location']);
    }
}
