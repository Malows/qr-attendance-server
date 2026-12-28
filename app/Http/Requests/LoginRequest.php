<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasLocalizedValidation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    use HasLocalizedValidation;

    protected function validationKey(): string
    {
        return 'auth_login';
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'username' => 'required|string',
            'password' => 'nullable|string|min:8',
        ];
    }
}
