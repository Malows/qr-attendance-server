<?php

namespace App\Http\Requests\Employees;

use App\Http\Requests\Concerns\HasLocalizedValidation;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordRequest extends FormRequest
{
    use HasLocalizedValidation;

    protected function validationKey(): string
    {
        return 'auth_update_password';
    }

    public function authorize(): bool
    {
        return auth('employee')->check();
    }

    public function rules(): array
    {
        $employee = $this->user('employee');

        return [
            'current_password' => $employee->force_password_change ? 'nullable' : 'required|string|current_password:employee',
            'new_password' => 'required|string|min:8|confirmed',
        ];
    }
}
