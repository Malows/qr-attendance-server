<?php

namespace App\Services\Employees;

use App\Models\Employee;

class ShowEmployeeDetailsAction
{
    public function execute(Employee $employee): Employee
    {
        return $employee->load(['attendances', 'locations']);
    }
}
