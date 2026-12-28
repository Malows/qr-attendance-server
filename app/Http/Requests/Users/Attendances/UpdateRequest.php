<?php

namespace App\Http\Requests\Users\Attendances;

use App\Http\Requests\Concerns\HasLocalizedValidation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRequest extends FormRequest
{
    use HasLocalizedValidation;

    protected function validationKey(): string
    {
        return 'users_attendances_update';
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Get the attendance from route
        $attendance = $this->route('attendance');

        // Check if user can update this specific attendance
        // This verifies permission and ownership through the policy
        return $this->user()->can('update', $attendance);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'check_in' => 'sometimes|required|date',
            'check_in_latitude' => 'nullable|numeric|between:-90,90',
            'check_in_longitude' => 'nullable|numeric|between:-180,180',
            'check_out' => 'nullable|date|after:check_in',
            'check_out_latitude' => 'nullable|numeric|between:-90,90',
            'check_out_longitude' => 'nullable|numeric|between:-180,180',
            'notes' => 'nullable|string|max:1000',
        ];
    }
}
