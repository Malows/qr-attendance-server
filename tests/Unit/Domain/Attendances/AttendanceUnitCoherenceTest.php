<?php

use App\Domain\Attendances\AttendanceUnitCoherence;
use App\Models\Employee;
use App\Models\Location;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

test('attendance unit coherence compares organization units', function () {
    $coherence = new AttendanceUnitCoherence;

    $unitA = (string) Str::uuid();
    $unitB = (string) Str::uuid();

    $employee = new Employee(['organization_unit_id' => $unitA]);
    $sameLocation = new Location(['organization_unit_id' => $unitA]);
    $otherLocation = new Location(['organization_unit_id' => $unitB]);

    expect($coherence->isCoherent($employee, $sameLocation))->toBeTrue();
    expect($coherence->isCoherent($employee, $otherLocation))->toBeFalse();

    $coherence->assertCoherent($employee, $sameLocation);

    expect(fn () => $coherence->assertCoherent($employee, $otherLocation))
        ->toThrow(ValidationException::class, $coherence->errorMessage());
});
