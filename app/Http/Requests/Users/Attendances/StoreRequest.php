<?php

namespace App\Http\Requests\Users\Attendances;

use App\Domain\Attendances\AttendanceUnitCoherence;
use App\Http\Requests\Concerns\HasLocalizedValidation;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Location;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
        $user = $this->user();

        if (! $user->can('create', Attendance::class)) {
            return false;
        }

        if ($user->isAdministrator()) {
            return true;
        }

        if ($user->organization_unit_id === null) {
            return false;
        }

        $employee = Employee::find($this->input('employee_id'));
        if ($employee && (string) $employee->organization_unit_id !== (string) $user->organization_unit_id) {
            return false;
        }

        $location = Location::find($this->input('location_id'));
        if ($location && (string) $location->organization_unit_id !== (string) $user->organization_unit_id) {
            return false;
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
            'employee_id' => [
                'required',
                'uuid',
                Rule::exists('employees', 'id')->whereNull('deleted_at'),
            ],
            'location_id' => [
                'required',
                'uuid',
                Rule::exists('locations', 'id')->whereNull('deleted_at'),
            ],
            'check_in' => 'required|date',
            'check_in_latitude' => 'nullable|numeric|between:-90,90',
            'check_in_longitude' => 'nullable|numeric|between:-180,180',
            'check_out' => 'nullable|date|after:check_in',
            'check_out_latitude' => 'nullable|numeric|between:-90,90',
            'check_out_longitude' => 'nullable|numeric|between:-180,180',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $employee = Employee::find($this->input('employee_id'));
            $location = Location::find($this->input('location_id'));

            if ($employee && $location) {
                $unitCoherence = app(AttendanceUnitCoherence::class);

                if (! $unitCoherence->isCoherent($employee, $location)) {
                    $validator->errors()->add('location_id', $unitCoherence->errorMessage());
                }
            }
        });
    }
}
