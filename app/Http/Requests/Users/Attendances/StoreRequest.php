<?php

namespace App\Http\Requests\Users\Attendances;

use App\Http\Requests\Concerns\HasLocalizedValidation;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Location;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    use HasLocalizedValidation;

    protected function validationKey(): string
    {
        return 'users_attendances_store';
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Check if user has permission to create attendances
        if (! $this->user()->can('create', Attendance::class)) {
            return false;
        }

        // If employee_id is provided, verify ownership
        if ($this->has('employee_id')) {
            $employee = Employee::find($this->input('employee_id'));
            if ($employee && $employee->user_id !== $this->user()->id) {
                return false;
            }
        }

        // If location_id is provided, verify ownership
        if ($this->has('location_id')) {
            $location = Location::find($this->input('location_id'));
            if ($location && $location->user_id !== $this->user()->id) {
                return false;
            }
        }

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
            'employee_id' => 'required|integer|exists:employees,id',
            'location_id' => 'required|integer|exists:locations,id',
            'check_in' => 'required|date',
            'check_in_latitude' => 'nullable|numeric|between:-90,90',
            'check_in_longitude' => 'nullable|numeric|between:-180,180',
            'check_out' => 'nullable|date|after:check_in',
            'check_out_latitude' => 'nullable|numeric|between:-90,90',
            'check_out_longitude' => 'nullable|numeric|between:-180,180',
            'notes' => 'nullable|string|max:1000',
        ];
    }
}
