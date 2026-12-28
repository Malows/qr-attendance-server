<?php

namespace App\Services\Employees;

use App\Models\Employee;
use App\Models\User;

class CreateEmployeeAction
{
    public function execute(User $user, array $data): Employee
    {
        $employee = new Employee($data);
        $employee->user()->associate($user);
        $employee->save();

        return $employee;
    }
}
