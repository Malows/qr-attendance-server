<?php

namespace App\Http\Requests\Users\Roles;

use App\Http\Requests\Concerns\HasLocalizedValidation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SyncRolesRequest extends FormRequest
{
    use HasLocalizedValidation;

    protected function validationKey(): string
    {
        return 'roles_sync';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'roles' => 'required|array',
            'roles.*' => 'string|exists:roles,name',
        ];
    }
}
