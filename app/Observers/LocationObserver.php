<?php

namespace App\Observers;

use App\Models\Location;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class LocationObserver
{
    /**
     * Generate the location QR code on creation.
     *
     * Note: QR generation runs synchronously for now. If demand grows,
     * this could be moved to a queued job or event.
     */
    public function created(Location $location): void
    {
        $qrCode = QrCode::size(300)->generate($location->qr_seed);
        $path = "qrs/{$location->qr_seed}.png";

        Storage::disk('public')->put($path, $qrCode);

        $location->updateQuietly([
            'qrcode_path' => $path,
            'qrcode_url' => url(Storage::url($path)),
        ]);
    }
}
