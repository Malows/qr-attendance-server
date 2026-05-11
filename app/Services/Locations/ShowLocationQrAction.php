<?php

namespace App\Services\Locations;

use App\Models\Location;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ShowLocationQrAction
{
    public function execute(Location $location): BinaryFileResponse
    {
        $relativePath = $location->qrcode_path ?: "qrs/{$location->uuid}.png";

        abort_unless(Storage::disk('public')->exists($relativePath), 404, 'QR code file not found.');

        $fullPath = Storage::disk('public')->path($relativePath);

        return response()->file($fullPath, [
            'Content-Type' => 'image/png',
        ]);
    }
}
