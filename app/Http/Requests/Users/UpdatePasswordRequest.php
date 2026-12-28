<?php

namespace App\Http\Requests\Users;

use App\Http\Requests\Auth\UpdatePasswordRequest as BaseUpdatePasswordRequest;

class UpdatePasswordRequest extends BaseUpdatePasswordRequest
{
    protected function guardName(): string
    {
        return 'api';
    }
}
