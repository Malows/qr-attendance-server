<?php

namespace App\Services\Locations;

use App\Models\Location;
use App\Models\User;
use App\Services\OrganizationUnits\ResolveOrganizationUnitForAssignment;

class CreateLocationAction
{
    public function __construct(
        private ResolveOrganizationUnitForAssignment $resolveOrganizationUnit
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, array $data): Location
    {
        $data['organization_unit_id'] = $this->resolveOrganizationUnit->execute(
            $user,
            $data['organization_unit_id'] ?? null
        );

        /** @var Location $location */
        $location = $user->locations()->create($data);

        return $location;
    }
}
