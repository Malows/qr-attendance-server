<?php

use App\Exceptions\ApiExceptionRenderer;
use App\Exceptions\Attendances\NoOpenAttendanceException;
use App\Exceptions\Locations\QrCodeNotFoundException;
use Illuminate\Http\Request;

it('renders api domain exceptions with their configured status and error key', function () {
    $renderer = new ApiExceptionRenderer;

    $noOpenResponse = $renderer->render(
        new NoOpenAttendanceException('No open attendance'),
        Request::create('/api/employees/attendances/check-out', 'POST')
    );

    expect($noOpenResponse)->not->toBeNull();
    expect($noOpenResponse->getStatusCode())->toBe(422);
    expect($noOpenResponse->getData(true))->toBe(['error' => 'No open attendance']);

    $qrResponse = $renderer->render(
        new QrCodeNotFoundException('QR code file not found.'),
        Request::create('/api/users/locations/1/qr', 'GET')
    );

    expect($qrResponse)->not->toBeNull();
    expect($qrResponse->getStatusCode())->toBe(404);
    expect($qrResponse->getData(true))->toBe(['error' => 'QR code file not found.']);
});

it('ignores exceptions outside api routes and unrelated exceptions', function () {
    $renderer = new ApiExceptionRenderer;

    expect($renderer->render(
        new NoOpenAttendanceException,
        Request::create('/web/dashboard', 'GET')
    ))->toBeNull();

    expect($renderer->render(
        new RuntimeException('unrelated'),
        Request::create('/api/health', 'GET')
    ))->toBeNull();
});
