<?php

namespace App\Services\Locations;

use App\Models\Location;

class DeleteLocationAction
{
    public function execute(Location $location): void
    {
        $location->delete();
    }
}
