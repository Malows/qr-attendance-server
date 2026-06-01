<?php

namespace App\DTOs\Attendances;

class CheckOutData
{
    public function __construct(
        public readonly float $latitude,
        public readonly float $longitude,
        public readonly ?string $notes = null
    ) {}

    /**
     * @param  array{latitude:numeric-string|float|int, longitude:numeric-string|float|int, notes?:string|null}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (float) $data['latitude'],
            (float) $data['longitude'],
            $data['notes'] ?? null
        );
    }
}
