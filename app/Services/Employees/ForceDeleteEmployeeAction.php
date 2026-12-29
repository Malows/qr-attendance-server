<?php

namespace App\Services\Employees;

use App\Models\Employee;

class ForceDeleteEmployeeAction
{
    public function execute(Employee $employee): void
    {
        $employee->forceDelete();
    }
}
