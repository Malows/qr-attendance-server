<?php

namespace App\DTOs\Attendances;

class AttendanceData
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public readonly array $data
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->data;
    }
}
