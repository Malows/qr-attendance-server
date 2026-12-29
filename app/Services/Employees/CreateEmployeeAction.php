<?php

namespace App\Services\Employees;

use App\Models\Employee;
use App\Models\User;
use App\Services\OrganizationUnits\ResolveOrganizationUnitForAssignment;

class CreateEmployeeAction
{
    public function __construct(
        private ResolveOrganizationUnitForAssignment $resolveOrganizationUnit
    ) {}

    public function execute(User $user, array $data): Employee
    {
        $data['organization_unit_id'] = $this->resolveOrganizationUnit->execute(
            $user,
            $data['organization_unit_id'] ?? null
        );

        $employee = new Employee($data);
        $employee->user()->associate($user);
        $employee->save();

        return $employee;
    }
}
