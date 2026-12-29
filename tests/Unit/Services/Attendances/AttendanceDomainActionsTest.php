<?php

use App\DTOs\Attendances\CheckInData;
use App\DTOs\Attendances\CheckOutData;
use App\Exceptions\Attendances\AlreadyCheckedInException;
use App\Exceptions\Attendances\NoOpenAttendanceException;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Location;
use App\Models\OrganizationUnit;
use App\Services\Attendances\CheckInAction;
use App\Services\Attendances\CheckOutAction;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

uses(TestCase::class, DatabaseMigrations::class);

it('creates attendance and marks out-of-radius correctly on check-in', function () {
    $organizationUnit = OrganizationUnit::factory()->create();
    $employee = Employee::factory()->create(['organization_unit_id' => $organizationUnit->id]);
    $location = Location::factory()->create([
        'organization_unit_id' => $organizationUnit->id,
        'latitude' => 40.7128,
        'longitude' => -74.0060,
        'radius' => 100,
        'is_active' => true,
    ]);
    $employee->locations()->attach($location->id);

    $attendance = app(CheckInAction::class)->execute(
        $employee,
        $location,
        new CheckInData(40.7128, -74.0060, 'Unit check-in')
    );

    expect($attendance)->toBeInstanceOf(Attendance::class);
    expect($attendance->employee_id)->toBe($employee->id);
    expect($attendance->location_id)->toBe($location->id);
    expect($attendance->organization_unit_id)->toBe($organizationUnit->id);
    expect($attendance->is_out_of_radius)->toBeFalse();
});

it('throws AlreadyCheckedInException with open attendance details', function () {
    $organizationUnit = OrganizationUnit::factory()->create();
    $employee = Employee::factory()->create(['organization_unit_id' => $organizationUnit->id]);
    $location = Location::factory()->create([
        'organization_unit_id' => $organizationUnit->id,
        'is_active' => true,
    ]);
    $employee->locations()->attach($location->id);

    $openAttendance = Attendance::factory()->create([
        'employee_id' => $employee->id,
        'location_id' => $location->id,
        'check_out' => null,
    ]);

    try {
        app(CheckInAction::class)->execute(
            $employee,
            $location,
            new CheckInData(40.7128, -74.0060)
        );

        $this->fail('Expected AlreadyCheckedInException was not thrown.');
    } catch (AlreadyCheckedInException $exception) {
        expect($exception->getOpenAttendance()?->id)->toBe($openAttendance->id);
    }
});

it('checks out latest open attendance and updates coordinates', function () {
    $employee = Employee::factory()->create();
    $location = Location::factory()->create();

    Attendance::factory()->create([
        'employee_id' => $employee->id,
        'location_id' => $location->id,
        'check_in' => now()->subHours(3),
        'check_out' => now()->subHours(1),
    ]);

    $openAttendance = Attendance::factory()->create([
        'employee_id' => $employee->id,
        'location_id' => $location->id,
        'check_in' => now()->subMinutes(30),
        'check_out' => null,
        'notes' => 'Initial note',
    ]);

    $checkedOut = app(CheckOutAction::class)->execute(
        $employee,
        new CheckOutData(40.7130, -74.0062, 'Finalized shift')
    );

    expect($checkedOut->id)->toBe($openAttendance->id);
    expect($checkedOut->check_out)->not->toBeNull();
    expect($checkedOut->check_out_latitude)->toBe('40.7130000');
    expect($checkedOut->check_out_longitude)->toBe('-74.0062000');
    expect($checkedOut->notes)->toBe('Finalized shift');
});

it('throws NoOpenAttendanceException when employee has no open attendance', function () {
    $employee = Employee::factory()->create();

    expect(fn () => app(CheckOutAction::class)->execute(
        $employee,
        new CheckOutData(40.7130, -74.0062)
    ))->toThrow(NoOpenAttendanceException::class);
});
