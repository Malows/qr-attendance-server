<?php

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Location;
use App\Models\OrganizationUnit;
use App\Models\User;
use Illuminate\Database\Eloquent\SoftDeletes;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
});

test('organization unit has fillable attributes', function () {
    $organizationUnit = new OrganizationUnit;

    expect($organizationUnit->getFillable())->toBe(['name', 'is_active']);
});

test('organization unit is_active is cast to boolean', function () {
    $organizationUnit = OrganizationUnit::factory()->create(['is_active' => 1]);
    expect($organizationUnit->is_active)->toBeTrue();

    $organizationUnit = OrganizationUnit::factory()->create(['is_active' => 0]);
    expect($organizationUnit->is_active)->toBeFalse();
});

test('organization unit uses soft deletes', function () {
    $organizationUnit = OrganizationUnit::factory()->create();

    expect(in_array(SoftDeletes::class, class_uses($organizationUnit)))->toBeTrue();

    $organizationUnit->delete();

    expect(OrganizationUnit::find($organizationUnit->id))->toBeNull();
    expect(OrganizationUnit::withTrashed()->find($organizationUnit->id))->not->toBeNull();
});

test('organization unit has many users locations employees and attendances', function () {
    $organizationUnit = OrganizationUnit::factory()->create();
    $user = User::factory()->create(['organization_unit_id' => $organizationUnit->id]);
    $location = Location::factory()->create(['organization_unit_id' => $organizationUnit->id]);
    $employee = Employee::factory()->create(['organization_unit_id' => $organizationUnit->id]);
    $attendance = Attendance::factory()->create([
        'employee_id' => $employee->id,
        'location_id' => $location->id,
        'organization_unit_id' => $organizationUnit->id,
    ]);

    expect($organizationUnit->users->pluck('id'))->toContain($user->id);
    expect($organizationUnit->locations->pluck('id'))->toContain($location->id);
    expect($organizationUnit->employees->pluck('id'))->toContain($employee->id);
    expect($organizationUnit->attendances->pluck('id'))->toContain($attendance->id);
});

test('organization unit activity log options are configured', function () {
    $options = (new OrganizationUnit)->getActivitylogOptions();

    expect($options->logAttributes)->toBe(['name', 'is_active']);
    expect($options->logOnlyDirty)->toBeTrue();
    expect($options->logEmptyChanges)->toBeFalse();
});

test('organization unit create and update are logged', function () {
    $organizationUnit = OrganizationUnit::factory()->create();

    $this->assertDatabaseHas('activity_log', [
        'subject_type' => OrganizationUnit::class,
        'subject_id' => $organizationUnit->id,
        'event' => 'created',
    ]);

    $organizationUnit->update(['name' => 'Updated Unit']);

    $this->assertDatabaseHas('activity_log', [
        'subject_type' => OrganizationUnit::class,
        'subject_id' => $organizationUnit->id,
        'event' => 'updated',
    ]);
});

test('organization unit factory creates active unit', function () {
    $organizationUnit = OrganizationUnit::factory()->create();

    expect($organizationUnit)->toBeInstanceOf(OrganizationUnit::class);
    expect($organizationUnit->name)->toBeString();
    expect($organizationUnit->is_active)->toBeTrue();
});
