<?php

namespace App\Http\Requests\Users\Users;

use App\Http\Requests\Concerns\HasLocalizedValidation;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRequest extends FormRequest
{
    use HasLocalizedValidation;

    protected function validationKey(): string
    {
        return 'users_users_store';
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', User::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'force_password_change' => ['sometimes', 'boolean'],
            'role' => ['sometimes', 'string', Rule::in(['administrator', 'manager', 'supervisor'])],
            'organization_unit_id' => [
                Rule::requiredIf(fn () => ($this->input('role') ?? 'supervisor') !== 'administrator'),
                'nullable',
                'integer',
                Rule::exists('organization_units', 'id')->whereNull('deleted_at'),
            ],
        ];
    }
}
