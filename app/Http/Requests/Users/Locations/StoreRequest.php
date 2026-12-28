<?php

namespace App\Http\Requests\Users\Locations;

use App\Http\Requests\Concerns\HasLocalizedValidation;
use App\Models\Location;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRequest extends FormRequest
{
    use HasLocalizedValidation;

    protected function validationKey(): string
    {
        return 'users_locations_store';
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user->can('create', Location::class)) {
            return false;
        }

        if ($user->isAdministrator()) {
            return true;
        }

        if ($user->organization_unit_id === null) {
            return false;
        }

        $requestedUnitId = $this->input('organization_unit_id');

        return $requestedUnitId === null
            || $requestedUnitId === ''
            || (int) $requestedUnitId === (int) $user->organization_unit_id;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'organization_unit_id' => [
                Rule::requiredIf(fn () => $this->user()?->isAdministrator() === true),
                'nullable',
                'integer',
                Rule::exists('organization_units', 'id')->whereNull('deleted_at'),
            ],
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
