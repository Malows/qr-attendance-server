<?php

namespace App\Http\Requests\Employees;

use App\Http\Requests\Concerns\HasLocalizedValidation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckInRequest extends FormRequest
{
    use HasLocalizedValidation;

    protected function validationKey(): string
    {
        return 'employees_check_in';
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Don't authorize if there's already an open attendance
        // This will be handled by the controller with a proper error message
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $employee = $this->user('employee');

        return [
            'location_id' => [
                'required',
                'integer',
                Rule::exists('locations', 'id')->where(function ($query) use ($employee) {
                    return $query
                        ->whereNull('deleted_at')
                        ->where('is_active', true)
                        ->where('organization_unit_id', $employee?->organization_unit_id)
                        ->whereIn('id', function ($subQuery) use ($employee) {
                            $subQuery
                                ->select('location_id')
                                ->from('employee_location')
                                ->where('employee_id', $employee?->id);
                        });
                }),
            ],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
