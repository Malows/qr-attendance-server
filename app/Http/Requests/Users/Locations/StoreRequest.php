<?php

namespace App\Http\Requests\Users\Locations;

use App\Http\Requests\Concerns\AuthorizesOrganizationUnitAssignment;
use App\Http\Requests\Concerns\HasLocalizedValidation;
use App\Models\Location;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    use AuthorizesOrganizationUnitAssignment, HasLocalizedValidation;

    protected function validationKey(): string
    {
        return 'users_locations_store';
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->authorizeOrganizationUnitAssignment(Location::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->organizationUnitAssignmentRules(),
            'name' => 'required|string|max:255',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:255',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
        ];
    }
}
