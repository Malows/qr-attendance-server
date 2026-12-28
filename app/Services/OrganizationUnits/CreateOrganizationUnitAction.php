<?php

namespace App\Services\OrganizationUnits;

use App\Models\OrganizationUnit;

class CreateOrganizationUnitAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): OrganizationUnit
    {
        return OrganizationUnit::create([
            'name' => $data['name'],
            'is_active' => $data['is_active'] ?? true,
        ]);
    }
}
