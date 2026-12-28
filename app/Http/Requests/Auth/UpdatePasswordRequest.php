<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\HasLocalizedValidation;
use Illuminate\Foundation\Http\FormRequest;

abstract class UpdatePasswordRequest extends FormRequest
{
    use HasLocalizedValidation;

    protected function validationKey(): string
    {
        return 'auth_update_password';
    }

    abstract protected function guardName(): string;

    public function authorize(): bool
    {
        return $this->user($this->guardName()) !== null;
    }

    public function rules(): array
    {
        $guard = $this->guardName();
        $authenticatable = $this->user($guard);

        return [
            'current_password' => $authenticatable->force_password_change
                ? 'nullable'
                : 'required|string|current_password:'.$guard,
            'new_password' => 'required|string|min:8|confirmed',
        ];
    }
}
