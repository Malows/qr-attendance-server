<?php

namespace App\Services\Locations;

use App\Models\Location;

class RestoreLocationAction
{
    public function execute(Location $location): Location
    {
        $location->restore();

        return $location;
    }
}
