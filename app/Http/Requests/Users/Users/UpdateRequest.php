<?php

namespace App\Http\Requests\Users\Users;

use App\Http\Requests\Concerns\HasLocalizedValidation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateRequest extends FormRequest
{
    use HasLocalizedValidation;

    protected function validationKey(): string
    {
        return 'users_users_update';
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->route('user');

        return $this->user()->can('update', $user);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = $this->route('user');

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'password' => ['sometimes', 'string', 'min:8', 'confirmed'],
            'force_password_change' => ['sometimes', 'boolean'],
            'role' => ['sometimes', 'string', Rule::in(['administrator', 'manager', 'supervisor'])],
            'organization_unit_id' => [
                'nullable',
                'integer',
                Rule::exists('organization_units', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $user = $this->route('user');
            $role = $this->input('role') ?? ($user?->getRoleNames()->first() ?? 'supervisor');
            $organizationUnitId = array_key_exists('organization_unit_id', $this->all())
                ? $this->input('organization_unit_id')
                : $user?->organization_unit_id;

            if ($role !== 'administrator' && $organizationUnitId === null) {
                $validator->errors()->add(
                    'organization_unit_id',
                    'The organization unit field is required for non-administrator users.'
                );
            }
        });
    }
}
