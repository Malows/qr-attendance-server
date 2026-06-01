<?php

namespace App\Services\Locations;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class ListUserLocationsAction
{
    public function execute(User $user): Collection
    {
        return $user->locations()
            ->withCount('attendances')
            ->get();
    }
}
