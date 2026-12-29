<?php

namespace App\Http\Requests\Users\OrganizationUnits;

use App\Http\Requests\Concerns\HasLocalizedValidation;
use App\Models\OrganizationUnit;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    use HasLocalizedValidation;

    protected function validationKey(): string
    {
        return 'users_organization_units_store';
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', OrganizationUnit::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'is_active' => 'boolean',
        ];
    }
}
