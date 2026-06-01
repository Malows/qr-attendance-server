<?php

namespace App\Services\Locations;

use App\Models\Location;

class ShowLocationDetailsAction
{
    public function execute(Location $location): Location
    {
        return $location->load('attendances');
    }
}
