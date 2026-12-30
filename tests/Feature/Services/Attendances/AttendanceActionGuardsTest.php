<?php

use App\DTOs\Attendances\CreateAttendanceData;
use App\DTOs\Attendances\UpdateAttendanceData;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Location;
use App\Models\OrganizationUnit;
use App\Models\Role;
use App\Models\User;
use App\Services\Attendances\CreateAttendanceAction;
use App\Services\Attendances\UpdateAttendanceAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);

    $this->unitA = OrganizationUnit::factory()->create();
    $this->unitB = OrganizationUnit::factory()->create();
    $this->employee = Employee::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $this->location = Location::factory()->create([
        'organization_unit_id' => $this->unitA->id,
        'is_active' => true,
    ]);
});

function attendanceData(string $employeeId, string $locationId): CreateAttendanceData
{
    return new CreateAttendanceData($employeeId, $locationId, now()->toDateTimeString());
}

test('create attendance action rejects actor without create permission', function () {
    $actor = User::factory()->create();

    expect(fn () => app(CreateAttendanceAction::class)->execute(
        $actor,
        attendanceData($this->employee->id, $this->location->id)
    ))->toThrow(AuthorizationException::class);
});

test('create attendance action rejects missing employee and location', function () {
    $admin = User::factory()->create(['organization_unit_id' => null]);
    $admin->assignRole(Role::findByName('administrator', 'api'));
    $missingId = (string) Str::uuid();

    expect(fn () => app(CreateAttendanceAction::class)->execute(
        $admin,
        attendanceData($missingId, $this->location->id)
    ))->toThrow(ValidationException::class);

    expect(fn () => app(CreateAttendanceAction::class)->execute(
        $admin,
        attendanceData($this->employee->id, $missingId)
    ))->toThrow(ValidationException::class);
});

test('create attendance action rejects incoherent units', function () {
    $otherLocation = Location::factory()->create(['organization_unit_id' => $this->unitB->id]);
    $admin = User::factory()->create(['organization_unit_id' => null]);
    $admin->assignRole(Role::findByName('administrator', 'api'));

    expect(fn () => app(CreateAttendanceAction::class)->execute(
        $admin,
        attendanceData($this->employee->id, $otherLocation->id)
    ))->toThrow(ValidationException::class);
});

test('create attendance action rejects non admin without unit or from another unit', function () {
    $managerWithoutUnit = User::factory()->create(['organization_unit_id' => null]);
    $managerWithoutUnit->assignRole(Role::findByName('manager', 'api'));

    expect(fn () => app(CreateAttendanceAction::class)->execute(
        $managerWithoutUnit,
        attendanceData($this->employee->id, $this->location->id)
    ))->toThrow(AuthorizationException::class);

    $managerOtherUnit = User::factory()->create(['organization_unit_id' => $this->unitB->id]);
    $managerOtherUnit->assignRole(Role::findByName('manager', 'api'));

    expect(fn () => app(CreateAttendanceAction::class)->execute(
        $managerOtherUnit,
        attendanceData($this->employee->id, $this->location->id)
    ))->toThrow(AuthorizationException::class);
});

test('create attendance action succeeds for authorized manager in own unit', function () {
    $manager = User::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $manager->assignRole(Role::findByName('manager', 'api'));

    $attendance = app(CreateAttendanceAction::class)->execute(
        $manager,
        attendanceData($this->employee->id, $this->location->id)
    );

    expect($attendance->organization_unit_id)->toBe($this->unitA->id);
});

test('update attendance action rejects unauthorized actor', function () {
    $attendance = Attendance::factory()->create([
        'employee_id' => $this->employee->id,
        'location_id' => $this->location->id,
        'organization_unit_id' => $this->unitA->id,
    ]);
    $actor = User::factory()->create();

    expect(fn () => app(UpdateAttendanceAction::class)->execute(
        $actor,
        $attendance,
        UpdateAttendanceData::fromArray(['notes' => 'Nope'])
    ))->toThrow(AuthorizationException::class);
});
