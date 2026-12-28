<?php

namespace App\Services\Employees;

use App\Models\Employee;

class ResetEmployeePasswordAction
{
    public function execute(Employee $employee): Employee
    {
        $employee->update([
            'password' => null,
            'force_password_change' => true,
        ]);

        return $employee;
    }
}
