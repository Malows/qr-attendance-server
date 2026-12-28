<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Rule;

trait HandlesListFilters
{
    protected function hasListParameter(string $key): bool
    {
        return $this->query->has($key) || $this->request->has($key);
    }

    protected function authorizeListFilters(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        if ($user->isAdministrator()) {
            return true;
        }

        if ($this->hasListParameter('trashed')) {
            return false;
        }

        if ($this->hasListParameter('organization_unit_id')) {
            $requestedUnitId = $this->input('organization_unit_id');

            if ($requestedUnitId !== null && $requestedUnitId !== '') {
                if ((int) $requestedUnitId !== (int) $user->organization_unit_id) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function listFilterRules(): array
    {
        return [
            'organization_unit_id' => [
                'nullable',
                'integer',
                Rule::exists('organization_units', 'id')->whereNull('deleted_at'),
            ],
            'trashed' => ['nullable', 'string', Rule::in(['only', 'with'])],
        ];
    }

    protected function requestedOrganizationUnitId(): ?int
    {
        if (! $this->filled('organization_unit_id')) {
            return null;
        }

        return (int) $this->input('organization_unit_id');
    }

    protected function requestedTrashed(): ?string
    {
        if (! $this->filled('trashed')) {
            return null;
        }

        return (string) $this->input('trashed');
    }
}
