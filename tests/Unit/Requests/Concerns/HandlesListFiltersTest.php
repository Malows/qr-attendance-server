<?php

use App\Http\Requests\Concerns\HandlesListFilters;
use Illuminate\Foundation\Http\FormRequest;

test('list filters authorization denies unauthenticated request', function () {
    $request = new class extends FormRequest
    {
        use HandlesListFilters;

        public function authorize(): bool
        {
            return $this->authorizeListFilters();
        }

        public function rules(): array
        {
            return [];
        }
    };

    $request->setUserResolver(fn () => null);

    expect($request->authorize())->toBeFalse();
});
