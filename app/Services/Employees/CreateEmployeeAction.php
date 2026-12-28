<?php

namespace App\Services\Employees;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CreateEmployeeAction
{
    public function execute(User $user, array $data): Employee
    {
        if ($user->isAdministrator()) {
            if (empty($data['organization_unit_id'])) {
                throw ValidationException::withMessages([
                    'organization_unit_id' => ['The organization unit field is required.'],
                ]);
            }
        } else {
            if ($user->organization_unit_id === null) {
                throw ValidationException::withMessages([
                    'organization_unit_id' => ['The user must belong to an organization unit.'],
                ]);
            }

            $data['organization_unit_id'] = $user->organization_unit_id;
        }

        $employee = new Employee($data);
        $employee->user()->associate($user);
        $employee->save();

        return $employee;
    }
}
