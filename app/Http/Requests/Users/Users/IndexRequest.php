<?php

namespace App\Http\Requests\Users\Users;

use App\Http\Requests\Concerns\HandlesListFilters;
use App\Http\Requests\Concerns\HasLocalizedValidation;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexRequest extends FormRequest
{
    use HandlesListFilters, HasLocalizedValidation;

    protected function validationKey(): string
    {
        return 'users_users_index';
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', User::class) && $this->authorizeListFilters();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', 'string', Rule::in(['administrator', 'manager', 'supervisor'])],
            'sort_by' => ['nullable', 'string', Rule::in(['name', 'email', 'created_at', 'updated_at'])],
            'sort_order' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
            ...$this->listFilterRules(),
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */

    /**
     * Get custom messages for validator errors.
     */
}
