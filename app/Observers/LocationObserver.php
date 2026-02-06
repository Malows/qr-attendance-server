<?php

namespace App\Observers;

use App\Models\Location;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class LocationObserver
{
    public function created(Location $location): void
    {

        $qrCode = QrCode::size(300)->generate($location->uuid);
        $path = "qrs/{$location->uuid}.png";

        Storage::disk('public')->put($path, $qrCode);

        $location->qrcode_path = $path;
        $location->qrcode_url = url(Storage::url($path));
        $location->save();
    }
}
