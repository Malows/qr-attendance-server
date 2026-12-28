<?php

namespace App\Http\Requests\Users;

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
        // User must be authenticated to update their password
        return $this->user('api') !== null;
    }

    public function rules(): array
    {
        $user = $this->user('api');

        return [
            'current_password' => $user->force_password_change ? 'nullable' : 'required|string|current_password:api',
            'new_password' => 'required|string|min:8|confirmed',
        ];
    }
}
