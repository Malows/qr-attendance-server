<?php

namespace App\Services\Locations;

use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class ListUserLocationsAction
{
    /**
     * @param  array{organization_unit_id?: int|null, trashed?: string|null}  $filters
     */
    public function execute(User $user, array $filters = []): Collection
    {
        $query = Location::query()
            ->visible($user, isset($filters['organization_unit_id']) ? (int) $filters['organization_unit_id'] : null)
            ->withCount('attendances');

        if ($user->isAdministrator() && ! empty($filters['trashed'])) {
            if ($filters['trashed'] === 'only') {
                $query->onlyTrashed();
            } elseif ($filters['trashed'] === 'with') {
                $query->withTrashed();
            }
        }

        return $query->get();
    }
}
