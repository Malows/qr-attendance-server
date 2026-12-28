<?php

namespace App\Http\Requests\Employees;

use App\Http\Requests\Auth\LoginRequest as BaseLoginRequest;

class LoginRequest extends BaseLoginRequest
{
    /**
     * @return array<int, string>
     */
    protected function passwordRules(): array
    {
        return ['nullable', 'string'];
    }
}
