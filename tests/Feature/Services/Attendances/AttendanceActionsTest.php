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
use App\Services\Attendances\GetCurrentAttendanceAction;
use Illuminate\Validation\ValidationException;

test('check in action creates attendance for employee and location', function () {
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
        new CheckInData(40.7128, -74.0060, 'On site')
    );

    expect($attendance)->toBeInstanceOf(Attendance::class);
    expect($attendance?->employee_id)->toBe($employee->id);
    expect($attendance?->location_id)->toBe($location->id);
    expect($attendance?->organization_unit_id)->toBe($organizationUnit->id);
    expect($attendance?->notes)->toBe('On site');
    expect($attendance?->is_out_of_radius)->toBeFalse();
});

test('check in action rejects inactive or unassigned location', function () {
    $organizationUnit = OrganizationUnit::factory()->create();
    $employee = Employee::factory()->create(['organization_unit_id' => $organizationUnit->id]);
    $unassignedLocation = Location::factory()->create([
        'organization_unit_id' => $organizationUnit->id,
        'is_active' => true,
    ]);
    $inactiveLocation = Location::factory()->create([
        'organization_unit_id' => $organizationUnit->id,
        'is_active' => false,
    ]);
    $employee->locations()->attach($inactiveLocation->id);

    expect(fn () => app(CheckInAction::class)->execute(
        $employee,
        $unassignedLocation,
        new CheckInData(40.7128, -74.0060)
    ))->toThrow(ValidationException::class);

    expect(fn () => app(CheckInAction::class)->execute(
        $employee,
        $inactiveLocation,
        new CheckInData(40.7128, -74.0060)
    ))->toThrow(ValidationException::class);
});

test('check in action throws exception when employee already has open attendance', function () {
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

test('check out action updates latest open attendance', function () {
    $employee = Employee::factory()->create();
    $location = Location::factory()->create();

    $attendance = Attendance::factory()->create([
        'employee_id' => $employee->id,
        'location_id' => $location->id,
        'check_out' => null,
        'notes' => 'Start note',
    ]);

    $checkedOut = app(CheckOutAction::class)->execute(
        $employee,
        new CheckOutData(40.7130, -74.0062, 'End note')
    );

    expect($checkedOut)->toBeInstanceOf(Attendance::class);
    expect($checkedOut?->id)->toBe($attendance->id);
    expect($checkedOut?->check_out)->not()->toBeNull();
    expect($checkedOut?->check_out_latitude)->toBe('40.7130000');
    expect($checkedOut?->check_out_longitude)->toBe('-74.0062000');
    expect($checkedOut?->notes)->toBe('End note');
});

test('check out action throws exception when no open attendance exists', function () {
    $employee = Employee::factory()->create();

    expect(fn () => app(CheckOutAction::class)->execute(
        $employee,
        new CheckOutData(40.7130, -74.0062)
    ))->toThrow(NoOpenAttendanceException::class);
});

test('get current attendance action returns open attendance with location relation', function () {
    $employee = Employee::factory()->create();
    $location = Location::factory()->create();

    Attendance::factory()->create([
        'employee_id' => $employee->id,
        'location_id' => $location->id,
        'check_out' => now(),
    ]);

    $openAttendance = Attendance::factory()->create([
        'employee_id' => $employee->id,
        'location_id' => $location->id,
        'check_out' => null,
    ]);

    $current = app(GetCurrentAttendanceAction::class)->execute($employee);

    expect($current)->toBeInstanceOf(Attendance::class);
    expect($current?->id)->toBe($openAttendance->id);
    expect($current?->relationLoaded('location'))->toBeTrue();
});
