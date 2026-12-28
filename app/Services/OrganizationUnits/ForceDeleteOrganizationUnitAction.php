<?php

namespace App\Services\OrganizationUnits;

use App\Models\OrganizationUnit;

class ForceDeleteOrganizationUnitAction
{
    public function execute(OrganizationUnit $organizationUnit): void
    {
        $organizationUnit->forceDelete();
    }
}
