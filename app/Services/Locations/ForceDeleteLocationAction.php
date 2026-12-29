<?php

namespace App\Services\Locations;

use App\Models\Location;

class ForceDeleteLocationAction
{
    public function execute(Location $location): void
    {
        $location->forceDelete();
    }
}
