<?php

use App\Domain\Geo\GeofenceCalculator;

it('returns true when the point is inside the radius', function () {
    $calculator = new GeofenceCalculator;

    expect($calculator->isWithinRadius(40.7128, -74.0060, 40.7128, -74.0060, 100))->toBeTrue();
});

it('returns false when the point is outside the radius', function () {
    $calculator = new GeofenceCalculator;

    expect($calculator->isWithinRadius(40.7138, -74.0060, 40.7128, -74.0060, 100))->toBeFalse();
});

it('accepts a point near the radius boundary', function () {
    $calculator = new GeofenceCalculator;

    expect($calculator->isWithinRadius(40.7138, -74.0060, 40.7128, -74.0060, 200))->toBeTrue();
});
