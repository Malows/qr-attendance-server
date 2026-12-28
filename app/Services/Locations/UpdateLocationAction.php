<?php

namespace App\Services\Locations;

use App\Models\Location;

class UpdateLocationAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Location $location, array $data): Location
    {
        $location->update($data);

        return $location;
    }
}
