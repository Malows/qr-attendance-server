<?php

use App\Domain\Attendances\AttendanceUnitCoherence;
use App\Models\Employee;
use App\Models\Location;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

test('attendance unit coherence compares organization units', function () {
    $coherence = new AttendanceUnitCoherence;

    $employee = new Employee(['organization_unit_id' => 1]);
    $sameLocation = new Location(['organization_unit_id' => 1]);
    $otherLocation = new Location(['organization_unit_id' => 2]);

    expect($coherence->isCoherent($employee, $sameLocation))->toBeTrue();
    expect($coherence->isCoherent($employee, $otherLocation))->toBeFalse();

    $coherence->assertCoherent($employee, $sameLocation);

    expect(fn () => $coherence->assertCoherent($employee, $otherLocation))
        ->toThrow(ValidationException::class, $coherence->errorMessage());
});
