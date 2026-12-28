<?php

namespace App\Services\OrganizationUnits;

use App\Models\OrganizationUnit;

class ShowOrganizationUnitDetailsAction
{
    public function execute(OrganizationUnit $organizationUnit): OrganizationUnit
    {
        return $organizationUnit->loadCount(['users', 'locations', 'employees', 'attendances']);
    }
}
