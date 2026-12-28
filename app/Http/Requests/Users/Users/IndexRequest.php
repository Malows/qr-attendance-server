<?php

namespace App\Http\Requests\Users\Users;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', User::class);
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
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'search' => __('attributes.search'),
            'role' => __('attributes.role'),
            'sort_by' => __('attributes.sort_by'),
            'sort_order' => __('attributes.sort_order'),
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'role.in' => __('validation.in'),
            'sort_by.in' => __('validation.in'),
            'sort_order.in' => __('validation.in'),
        ];
    }
}
