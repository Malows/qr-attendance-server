<?php

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Location;
use App\Models\User;
use App\Services\Attendances\ListEmployeeAttendancesAction;
use App\Services\Attendances\ListUserAttendancesAction;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

uses(TestCase::class, DatabaseMigrations::class);

it('lists only attendances that belong to the given user tenant', function () {
    $owner = User::factory()->create();
    $otherOwner = User::factory()->create();

    $ownerEmployee = Employee::factory()->create(['user_id' => $owner->id]);
    $otherEmployee = Employee::factory()->create(['user_id' => $otherOwner->id]);

    $ownerLocation = Location::factory()->create(['user_id' => $owner->id]);
    $otherLocation = Location::factory()->create(['user_id' => $otherOwner->id]);

    $visibleAttendance = Attendance::factory()->create([
        'employee_id' => $ownerEmployee->id,
        'location_id' => $ownerLocation->id,
        'check_in' => now()->subDay(),
    ]);

    Attendance::factory()->create([
        'employee_id' => $otherEmployee->id,
        'location_id' => $otherLocation->id,
        'check_in' => now()->subDay(),
    ]);

    $result = app(ListUserAttendancesAction::class)->execute($owner);

    expect($result)->toHaveCount(1);
    expect($result->first()->id)->toBe($visibleAttendance->id);
    expect($result->first()->relationLoaded('employee'))->toBeTrue();
    expect($result->first()->relationLoaded('location'))->toBeTrue();
});

it('applies user attendance filters by employee location and date range', function () {
    $owner = User::factory()->create();
    $employeeA = Employee::factory()->create(['user_id' => $owner->id]);
    $employeeB = Employee::factory()->create(['user_id' => $owner->id]);

    $locationA = Location::factory()->create(['user_id' => $owner->id]);
    $locationB = Location::factory()->create(['user_id' => $owner->id]);

    $match = Attendance::factory()->create([
        'employee_id' => $employeeA->id,
        'location_id' => $locationA->id,
        'check_in' => now()->subDays(4),
    ]);

    Attendance::factory()->create([
        'employee_id' => $employeeB->id,
        'location_id' => $locationA->id,
        'check_in' => now()->subDays(4),
    ]);

    Attendance::factory()->create([
        'employee_id' => $employeeA->id,
        'location_id' => $locationB->id,
        'check_in' => now()->subDays(4),
    ]);

    Attendance::factory()->create([
        'employee_id' => $employeeA->id,
        'location_id' => $locationA->id,
        'check_in' => now()->subDays(15),
    ]);

    $result = app(ListUserAttendancesAction::class)->execute($owner, [
        'employee_id' => $employeeA->id,
        'location_id' => $locationA->id,
        'start_date' => now()->subDays(7)->toDateString(),
        'end_date' => now()->subDays(1)->toDateString(),
    ]);

    expect($result)->toHaveCount(1);
    expect($result->first()->id)->toBe($match->id);
});

it('lists only attendances of the authenticated employee and sorts by check in desc', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);
    $otherEmployee = Employee::factory()->create(['user_id' => $user->id]);
    $location = Location::factory()->create(['user_id' => $user->id]);

    $older = Attendance::factory()->create([
        'employee_id' => $employee->id,
        'location_id' => $location->id,
        'check_in' => now()->subDays(3),
    ]);

    $newer = Attendance::factory()->create([
        'employee_id' => $employee->id,
        'location_id' => $location->id,
        'check_in' => now()->subDay(),
    ]);

    Attendance::factory()->create([
        'employee_id' => $otherEmployee->id,
        'location_id' => $location->id,
        'check_in' => now()->subHours(12),
    ]);

    $result = app(ListEmployeeAttendancesAction::class)->execute($employee);

    expect($result)->toHaveCount(2);
    expect($result->first()->id)->toBe($newer->id);
    expect($result->last()->id)->toBe($older->id);
    expect($result->every(fn ($attendance) => $attendance->employee_id === $employee->id))->toBeTrue();
    expect($result->first()->relationLoaded('location'))->toBeTrue();
});

it('applies employee attendance filters by date and location', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);

    $locationA = Location::factory()->create(['user_id' => $user->id]);
    $locationB = Location::factory()->create(['user_id' => $user->id]);

    $match = Attendance::factory()->create([
        'employee_id' => $employee->id,
        'location_id' => $locationA->id,
        'check_in' => now()->subDays(3),
    ]);

    Attendance::factory()->create([
        'employee_id' => $employee->id,
        'location_id' => $locationB->id,
        'check_in' => now()->subDays(3),
    ]);

    Attendance::factory()->create([
        'employee_id' => $employee->id,
        'location_id' => $locationA->id,
        'check_in' => now()->subDays(10),
    ]);

    $result = app(ListEmployeeAttendancesAction::class)->execute($employee, [
        'location_id' => $locationA->id,
        'start_date' => now()->subDays(7)->toDateString(),
        'end_date' => now()->subDay()->toDateString(),
    ]);

    expect($result)->toHaveCount(1);
    expect($result->first()->id)->toBe($match->id);
});
