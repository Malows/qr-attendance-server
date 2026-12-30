<?php

namespace App\Http\Requests\Concerns;

use App\Models\User;
use Illuminate\Validation\Rule;

trait AuthorizesOrganizationUnitAssignment
{
    protected function authorizeOrganizationUnitAssignment(string $modelClass): bool
    {
        $user = $this->user();

        if (! $user instanceof User || ! $user->can('create', $modelClass)) {
            return false;
        }

        if ($user->isAdministrator()) {
            return true;
        }

        if ($user->organization_unit_id === null) {
            return false;
        }

        $requestedUnitId = $this->input('organization_unit_id');

        return $requestedUnitId === null
            || $requestedUnitId === ''
            || (string) $requestedUnitId === (string) $user->organization_unit_id;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function organizationUnitAssignmentRules(): array
    {
        return [
            'organization_unit_id' => [
                Rule::requiredIf(fn () => $this->user()?->isAdministrator() === true),
                'nullable',
                'uuid',
                Rule::exists('organization_units', 'id')->whereNull('deleted_at'),
            ],
        ];
    }
}
