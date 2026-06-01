<?php

use App\Models\Location;
use App\Services\Locations\ShowLocationQrAction;
use App\Exceptions\Locations\QrCodeNotFoundException;
use Illuminate\Support\Facades\Storage;

test('show location qr action returns png response when qr file exists', function () {
    Storage::fake('public');

    $location = Location::factory()->create([
        'qrcode_path' => 'qrs/test-qr.png',
    ]);

    Storage::disk('public')->put('qrs/test-qr.png', 'fake-png-bytes');

    $response = app(ShowLocationQrAction::class)->execute($location);

    expect($response->headers->get('content-type'))->toContain('image/png');
});

test('show location qr action aborts with 404 when qr file does not exist', function () {
    Storage::fake('public');

    $location = Location::withoutEvents(function () {
        return Location::factory()->create([
            'qrcode_path' => 'qrs/missing-qr.png',
        ]);
    });

    $this->expectException(QrCodeNotFoundException::class);
    $this->expectExceptionMessage('QR code file not found.');

    app(ShowLocationQrAction::class)->execute($location);
});
