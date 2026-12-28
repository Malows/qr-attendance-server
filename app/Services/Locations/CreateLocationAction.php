<?php

namespace App\Services\Locations;

use App\Models\Location;
use App\Models\User;

class CreateLocationAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, array $data): Location
    {
        /** @var Location $location */
        $location = $user->locations()->create($data);

        return $location;
    }
}
