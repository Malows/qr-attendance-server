<?php

namespace App\Services\Locations;

use App\Exceptions\Locations\QrCodeNotFoundException;
use App\Models\Location;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ShowLocationQrAction
{
    public function execute(Location $location): BinaryFileResponse
    {
        $relativePath = $location->qrcode_path ?: "qrs/{$location->qr_seed}.png";

        if (! Storage::disk('public')->exists($relativePath)) {
            throw new QrCodeNotFoundException('QR code file not found.');
        }

        $fullPath = Storage::disk('public')->path($relativePath);

        return response()->file($fullPath, [
            'Content-Type' => 'image/png',
        ]);
    }
}
