<?php

namespace App\Services\Locations;

use App\Models\Location;
use App\Models\User;
use App\Services\Concerns\AppliesOrganizationUnitFilters;
use Illuminate\Database\Eloquent\Collection;

class ListUserLocationsAction
{
    use AppliesOrganizationUnitFilters;

    /**
     * @param  array{organization_unit_id?: int|null, trashed?: string|null}  $filters
     */
    public function execute(User $user, array $filters = []): Collection
    {
        $query = $this->applyOrganizationVisibility(
            Location::query()->withCount('attendances'),
            $user,
            $filters
        );
        $query = $this->applyTrashedFilter($query, $user, $filters['trashed'] ?? null);

        return $query->get();
    }
}
