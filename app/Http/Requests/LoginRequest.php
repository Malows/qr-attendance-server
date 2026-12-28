<?php

namespace App\Http\Requests;

use App\Http\Requests\Auth\LoginRequest as BaseLoginRequest;
use App\Http\Requests\Concerns\HasLocalizedValidation;

class LoginRequest extends BaseLoginRequest
{
    use HasLocalizedValidation;

    protected function validationKey(): string
    {
        return 'auth_login';
    }

    protected function passwordRules(): string
    {
        return 'nullable|string|min:8';
    }
}
