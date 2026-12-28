<?php

namespace App\Http\Requests\Concerns;

trait HasLocalizedValidation
{
    abstract protected function validationKey(): string;

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = __('validation.forms.'.$this->validationKey().'.messages');

        return is_array($messages) ? $messages : [];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = __('attributes.forms.'.$this->validationKey().'.attributes');

        return is_array($attributes) ? $attributes : [];
    }
}
