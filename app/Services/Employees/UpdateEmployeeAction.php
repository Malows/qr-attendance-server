<?php

namespace App\Services\Employees;

use App\Models\Employee;

class UpdateEmployeeAction
{
    public function execute(Employee $employee, array $data): Employee
    {
        $employee->update($data);

        return $employee;
    }
}
