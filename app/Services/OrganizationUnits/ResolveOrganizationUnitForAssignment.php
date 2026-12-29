<?php

namespace App\Services\OrganizationUnits;

use App\Models\User;
use Illuminate\Validation\ValidationException;

class ResolveOrganizationUnitForAssignment
{
    public function execute(User $actor, mixed $requestedUnitId = null): string
    {
        if (! $actor->isAdministrator()) {
            if ($actor->organization_unit_id === null) {
                throw ValidationException::withMessages([
                    'organization_unit_id' => ['The user must belong to an organization unit.'],
                ]);
            }

            return (string) $actor->organization_unit_id;
        }

        if ($requestedUnitId === null || $requestedUnitId === '') {
            throw ValidationException::withMessages([
                'organization_unit_id' => ['The organization unit field is required.'],
            ]);
        }

        return (string) $requestedUnitId;
    }
}
