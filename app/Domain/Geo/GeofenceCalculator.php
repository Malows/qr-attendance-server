<?php

namespace App\Domain\Geo;

class GeofenceCalculator
{
    private const EARTH_RADIUS_METERS = 6371000;

    public function isWithinRadius(
        float $latitude,
        float $longitude,
        float $centerLatitude,
        float $centerLongitude,
        int $radiusMeters
    ): bool {
        $latFrom = deg2rad($centerLatitude);
        $lonFrom = deg2rad($centerLongitude);
        $latTo = deg2rad($latitude);
        $lonTo = deg2rad($longitude);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(
            pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)
        ));

        return ($angle * self::EARTH_RADIUS_METERS) <= $radiusMeters;
    }
}
