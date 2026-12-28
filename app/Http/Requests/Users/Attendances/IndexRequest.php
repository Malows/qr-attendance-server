<?php

namespace App\Http\Requests\Users\Attendances;

use App\Http\Requests\Concerns\HandlesListFilters;
use App\Http\Requests\Concerns\HasLocalizedValidation;
use App\Models\Attendance;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class IndexRequest extends FormRequest
{
    use HandlesListFilters, HasLocalizedValidation;

    protected function validationKey(): string
    {
        return 'users_attendances_index';
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Allow if user has permission to view attendances
        return $this->user()->can('viewAny', Attendance::class) && $this->authorizeListFilters();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'employee_id' => 'nullable|integer|exists:employees,id',
            'location_id' => 'nullable|integer|exists:locations,id',
            'start_date' => 'nullable|date|date_format:Y-m-d',
            'end_date' => 'nullable|date|date_format:Y-m-d|after_or_equal:start_date',
            ...$this->listFilterRules(),
        ];
    }
}
