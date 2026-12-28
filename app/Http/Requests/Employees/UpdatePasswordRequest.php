<?php

namespace App\Http\Requests\Employees;

use App\Http\Requests\Auth\UpdatePasswordRequest as BaseUpdatePasswordRequest;

class UpdatePasswordRequest extends BaseUpdatePasswordRequest
{
    protected function guardName(): string
    {
        return 'employee';
    }
}
