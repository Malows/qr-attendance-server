<?php

namespace App\Services\OrganizationUnits;

use App\Models\OrganizationUnit;

class UpdateOrganizationUnitAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(OrganizationUnit $organizationUnit, array $data): OrganizationUnit
    {
        $organizationUnit->update($data);

        return $organizationUnit;
    }
}
