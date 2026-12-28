<?php

namespace App\DTOs\Attendances;

class UpdateAttendanceData
{
    private const FIELDS = [
        'check_in',
        'check_out',
        'check_in_latitude',
        'check_in_longitude',
        'check_out_latitude',
        'check_out_longitude',
        'notes',
    ];

    /**
     * @param  array<int, string>  $present
     */
    public function __construct(
        public readonly ?string $checkIn = null,
        public readonly ?string $checkOut = null,
        public readonly ?float $checkInLatitude = null,
        public readonly ?float $checkInLongitude = null,
        public readonly ?float $checkOutLatitude = null,
        public readonly ?float $checkOutLongitude = null,
        public readonly ?string $notes = null,
        private readonly array $present = []
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $present = array_values(array_intersect(self::FIELDS, array_keys($data)));

        return new self(
            checkIn: array_key_exists('check_in', $data) ? (string) $data['check_in'] : null,
            checkOut: array_key_exists('check_out', $data) && $data['check_out'] !== null ? (string) $data['check_out'] : null,
            checkInLatitude: isset($data['check_in_latitude']) ? (float) $data['check_in_latitude'] : null,
            checkInLongitude: isset($data['check_in_longitude']) ? (float) $data['check_in_longitude'] : null,
            checkOutLatitude: isset($data['check_out_latitude']) ? (float) $data['check_out_latitude'] : null,
            checkOutLongitude: isset($data['check_out_longitude']) ? (float) $data['check_out_longitude'] : null,
            notes: array_key_exists('notes', $data) && $data['notes'] !== null ? (string) $data['notes'] : null,
            present: $present
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $values = [
            'check_in' => $this->checkIn,
            'check_out' => $this->checkOut,
            'check_in_latitude' => $this->checkInLatitude,
            'check_in_longitude' => $this->checkInLongitude,
            'check_out_latitude' => $this->checkOutLatitude,
            'check_out_longitude' => $this->checkOutLongitude,
            'notes' => $this->notes,
        ];

        return array_intersect_key($values, array_flip($this->present));
    }
}
