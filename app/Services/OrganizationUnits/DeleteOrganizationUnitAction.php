<?php

namespace App\Services\OrganizationUnits;

use App\Models\OrganizationUnit;

class DeleteOrganizationUnitAction
{
    public function execute(OrganizationUnit $organizationUnit): void
    {
        $organizationUnit->delete();
    }
}
