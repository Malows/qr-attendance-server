<?php

namespace App\DTOs\Attendances;

abstract class AttendanceCoordinatesData
{
    public function __construct(
        public readonly float $latitude,
        public readonly float $longitude,
        public readonly ?string $notes = null
    ) {}
}
