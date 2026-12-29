<?php

namespace App\Services\Employees;

use App\Models\Employee;

class RestoreEmployeeAction
{
    public function execute(Employee $employee): Employee
    {
        $employee->restore();

        return $employee;
    }
}
