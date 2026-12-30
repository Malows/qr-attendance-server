<?php

namespace App\Domain\Attendances;

use App\Models\Employee;
use App\Models\Location;
use Illuminate\Validation\ValidationException;

class AttendanceUnitCoherence
{
    public function isCoherent(Employee $employee, Location $location): bool
    {
        return (string) $employee->organization_unit_id === (string) $location->organization_unit_id;
    }

    public function assertCoherent(Employee $employee, Location $location): void
    {
        if (! $this->isCoherent($employee, $location)) {
            throw ValidationException::withMessages([
                'location_id' => [$this->errorMessage()],
            ]);
        }
    }

    public function errorMessage(): string
    {
        return 'The selected location must belong to the same organization unit as the employee.';
    }
}
