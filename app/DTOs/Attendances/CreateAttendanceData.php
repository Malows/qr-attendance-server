<?php

namespace App\DTOs\Attendances;

class CreateAttendanceData
{
    public function __construct(
        public readonly string $employeeId,
        public readonly string $locationId,
        public readonly string $checkIn,
        public readonly ?string $checkOut = null,
        public readonly ?float $checkInLatitude = null,
        public readonly ?float $checkInLongitude = null,
        public readonly ?float $checkOutLatitude = null,
        public readonly ?float $checkOutLongitude = null,
        public readonly ?string $notes = null
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) $data['employee_id'],
            (string) $data['location_id'],
            (string) $data['check_in'],
            isset($data['check_out']) ? (string) $data['check_out'] : null,
            isset($data['check_in_latitude']) ? (float) $data['check_in_latitude'] : null,
            isset($data['check_in_longitude']) ? (float) $data['check_in_longitude'] : null,
            isset($data['check_out_latitude']) ? (float) $data['check_out_latitude'] : null,
            isset($data['check_out_longitude']) ? (float) $data['check_out_longitude'] : null,
            isset($data['notes']) ? (string) $data['notes'] : null
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'employee_id' => $this->employeeId,
            'location_id' => $this->locationId,
            'check_in' => $this->checkIn,
            'check_out' => $this->checkOut,
            'check_in_latitude' => $this->checkInLatitude,
            'check_in_longitude' => $this->checkInLongitude,
            'check_out_latitude' => $this->checkOutLatitude,
            'check_out_longitude' => $this->checkOutLongitude,
            'notes' => $this->notes,
        ];
    }
}
