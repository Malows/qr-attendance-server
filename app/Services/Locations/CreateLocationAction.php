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
        return $user->locations()->create($data);
    }
}
