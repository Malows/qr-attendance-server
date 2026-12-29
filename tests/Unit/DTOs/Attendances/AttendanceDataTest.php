<?php

use App\DTOs\Attendances\CreateAttendanceData;
use App\DTOs\Attendances\UpdateAttendanceData;
use Illuminate\Support\Str;

it('builds typed create attendance data from an array', function () {
    $employeeId = (string) Str::uuid();
    $locationId = (string) Str::uuid();

    $data = CreateAttendanceData::fromArray([
        'employee_id' => $employeeId,
        'location_id' => $locationId,
        'check_in' => '2026-01-01 08:00:00',
        'check_in_latitude' => '40.7128',
        'check_in_longitude' => '-74.0060',
        'notes' => 'On site',
    ]);

    expect($data->employeeId)->toBe($employeeId);
    expect($data->locationId)->toBe($locationId);
    expect($data->checkIn)->toBe('2026-01-01 08:00:00');
    expect($data->checkInLatitude)->toBe(40.7128);
    expect($data->checkInLongitude)->toBe(-74.006);
    expect($data->toArray())->toEqual([
        'employee_id' => $employeeId,
        'location_id' => $locationId,
        'check_in' => '2026-01-01 08:00:00',
        'check_out' => null,
        'check_in_latitude' => 40.7128,
        'check_in_longitude' => -74.006,
        'check_out_latitude' => null,
        'check_out_longitude' => null,
        'notes' => 'On site',
    ]);
});

it('only includes provided fields in update attendance data', function () {
    $data = UpdateAttendanceData::fromArray([
        'notes' => 'Changed',
        'check_out_longitude' => '-74.0062',
    ]);

    expect($data->notes)->toBe('Changed');
    expect($data->checkOutLongitude)->toBe(-74.0062);
    expect($data->toArray())->toEqual([
        'check_out_longitude' => -74.0062,
        'notes' => 'Changed',
    ]);
});

it('preserves explicit null values in update attendance data', function () {
    $data = UpdateAttendanceData::fromArray([
        'notes' => null,
        'check_out' => null,
    ]);

    expect($data->toArray())->toEqual([
        'check_out' => null,
        'notes' => null,
    ]);
});
