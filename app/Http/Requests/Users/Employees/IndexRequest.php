<?php

namespace App\Http\Requests\Users\Employees;

use App\Http\Requests\Concerns\HandlesListFilters;
use App\Http\Requests\Concerns\HasLocalizedValidation;
use App\Models\Employee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class IndexRequest extends FormRequest
{
    use HandlesListFilters, HasLocalizedValidation;

    protected function validationKey(): string
    {
        return 'users_employees_index';
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Employee::class) && $this->authorizeListFilters();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
            ...$this->listFilterRules(),
        ];
    }
}
