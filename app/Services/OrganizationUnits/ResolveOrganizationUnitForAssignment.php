<?php

namespace App\Services\OrganizationUnits;

use App\Models\User;
use Illuminate\Validation\ValidationException;

class ResolveOrganizationUnitForAssignment
{
    public function execute(User $actor, mixed $requestedUnitId = null): int
    {
        if (! $actor->isAdministrator()) {
            if ($actor->organization_unit_id === null) {
                throw ValidationException::withMessages([
                    'organization_unit_id' => ['The user must belong to an organization unit.'],
                ]);
            }

            return (int) $actor->organization_unit_id;
        }

        if ($requestedUnitId === null || $requestedUnitId === '') {
            throw ValidationException::withMessages([
                'organization_unit_id' => ['The organization unit field is required.'],
            ]);
        }

        return (int) $requestedUnitId;
    }
}
