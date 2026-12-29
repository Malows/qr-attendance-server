<?php

namespace App\Services\OrganizationUnits;

use App\Models\OrganizationUnit;

class RestoreOrganizationUnitAction
{
    public function execute(OrganizationUnit $organizationUnit): OrganizationUnit
    {
        $organizationUnit->restore();

        return $organizationUnit;
    }
}
