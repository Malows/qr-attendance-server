<?php

namespace App\Services\OrganizationUnits;

use App\Models\OrganizationUnit;
use Illuminate\Database\Eloquent\Collection;

class ListOrganizationUnitsAction
{
    /**
     * @param  array{trashed?: string|null}  $filters
     */
    public function execute(array $filters = []): Collection
    {
        $query = OrganizationUnit::query();

        if (($filters['trashed'] ?? null) === 'only') {
            $query->onlyTrashed();
        } elseif (($filters['trashed'] ?? null) === 'with') {
            $query->withTrashed();
        }

        return $query->orderBy('name')->get();
    }
}
