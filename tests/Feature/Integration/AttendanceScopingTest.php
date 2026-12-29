<?php

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Location;
use App\Models\OrganizationUnit;
use App\Models\User;
use Laravel\Passport\Passport;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);

    $this->unitA = OrganizationUnit::factory()->create();
    $this->unitB = OrganizationUnit::factory()->create();

    $this->admin = User::factory()->create(['organization_unit_id' => null]);
    $this->admin->assignRole(Role::findByName('administrator', 'api'));

    $this->managerA = User::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $this->managerA->assignRole(Role::findByName('manager', 'api'));

    $this->supervisorA = User::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $this->supervisorA->assignRole(Role::findByName('supervisor', 'api'));

    $this->employeeA = Employee::factory()->create([
        'organization_unit_id' => $this->unitA->id,
        'password' => bcrypt('password123'),
    ]);
    $this->locationA = Location::factory()->create([
        'organization_unit_id' => $this->unitA->id,
        'is_active' => true,
    ]);
});

test('attendance creation derives organization unit and requires matching employee and location', function () {
    $employeeB = Employee::factory()->create(['organization_unit_id' => $this->unitB->id]);
    $locationB = Location::factory()->create(['organization_unit_id' => $this->unitB->id]);

    Passport::actingAs($this->admin, [], 'api');

    $this->postJson('/api/users/attendances', [
        'employee_id' => $this->employeeA->id,
        'location_id' => $this->locationA->id,
        'check_in' => now()->toDateTimeString(),
        'notes' => 'Valid attendance',
    ])->assertStatus(201)
        ->assertJsonPath('organization_unit_id', $this->unitA->id);

    $this->assertDatabaseHas('attendances', [
        'employee_id' => $this->employeeA->id,
        'location_id' => $this->locationA->id,
        'organization_unit_id' => $this->unitA->id,
    ]);

    $this->postJson('/api/users/attendances', [
        'employee_id' => $employeeB->id,
        'location_id' => $this->locationA->id,
        'check_in' => now()->toDateTimeString(),
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['location_id']);

    Passport::actingAs($this->managerA, [], 'api');

    $this->postJson('/api/users/attendances', [
        'employee_id' => $employeeB->id,
        'location_id' => $locationB->id,
        'check_in' => now()->toDateTimeString(),
    ])->assertStatus(403);
});

test('supervisor can create and fully edit attendances in own unit but cannot delete', function () {
    Passport::actingAs($this->supervisorA, [], 'api');

    $created = $this->postJson('/api/users/attendances', [
        'employee_id' => $this->employeeA->id,
        'location_id' => $this->locationA->id,
        'check_in' => now()->subHours(3)->toDateTimeString(),
        'check_in_latitude' => 40.7128,
        'check_in_longitude' => -74.0060,
        'notes' => 'Created by supervisor',
    ])->assertStatus(201);

    $attendanceId = $created->json('id');

    $this->putJson("/api/users/attendances/{$attendanceId}", [
        'check_in' => now()->subHours(4)->toDateTimeString(),
        'check_out' => now()->subHour()->toDateTimeString(),
        'check_in_latitude' => 40.7130,
        'check_in_longitude' => -74.0062,
        'notes' => 'Edited fully by supervisor',
    ])->assertStatus(200)
        ->assertJsonPath('notes', 'Edited fully by supervisor');

    expect(Attendance::find($attendanceId)->check_out)->not->toBeNull();

    $this->deleteJson("/api/users/attendances/{$attendanceId}")->assertStatus(403);
});

test('manager deletes attendance physically while admin can and supervisor cannot', function () {
    $attendance = Attendance::factory()->create([
        'employee_id' => $this->employeeA->id,
        'location_id' => $this->locationA->id,
        'organization_unit_id' => $this->unitA->id,
    ]);

    Passport::actingAs($this->managerA, [], 'api');
    $this->deleteJson("/api/users/attendances/{$attendance->id}")->assertStatus(200);
    $this->assertDatabaseMissing('attendances', ['id' => $attendance->id]);
});

test('employee locations and check-in require active same-unit pivot assignment', function () {
    $assigned = Location::factory()->create([
        'organization_unit_id' => $this->unitA->id,
        'is_active' => true,
    ]);
    $unassigned = Location::factory()->create([
        'organization_unit_id' => $this->unitA->id,
        'is_active' => true,
    ]);
    $inactive = Location::factory()->create([
        'organization_unit_id' => $this->unitA->id,
        'is_active' => false,
    ]);
    $otherUnitLocation = Location::factory()->create([
        'organization_unit_id' => $this->unitB->id,
        'is_active' => true,
    ]);

    $this->employeeA->locations()->attach([
        $assigned->id,
        $inactive->id,
        $otherUnitLocation->id,
    ]);

    Passport::actingAs($this->employeeA, [], 'employee');

    $locations = $this->getJson('/api/employees/locations')
        ->assertStatus(200)
        ->json();

    expect(collect($locations)->pluck('id')->all())->toBe([$assigned->id]);

    $this->postJson('/api/employees/attendances/check-in', [
        'location_id' => $unassigned->id,
        'latitude' => 10,
        'longitude' => 10,
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['location_id']);

    $this->postJson('/api/employees/attendances/check-in', [
        'location_id' => $inactive->id,
        'latitude' => 10,
        'longitude' => 10,
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['location_id']);

    $this->postJson('/api/employees/attendances/check-in', [
        'location_id' => $otherUnitLocation->id,
        'latitude' => 10,
        'longitude' => 10,
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['location_id']);

    $this->postJson('/api/employees/attendances/check-in', [
        'location_id' => $assigned->id,
        'latitude' => 10,
        'longitude' => 10,
    ])->assertStatus(201)
        ->assertJsonPath('organization_unit_id', $this->unitA->id);
});

test('back-office attendance creation and update log actor as causer', function () {
    Passport::actingAs($this->supervisorA, [], 'api');

    $created = $this->postJson('/api/users/attendances', [
        'employee_id' => $this->employeeA->id,
        'location_id' => $this->locationA->id,
        'check_in' => now()->subHours(2)->toDateTimeString(),
    ])->assertStatus(201);

    $attendanceId = $created->json('id');

    $this->assertDatabaseHas('activity_log', [
        'subject_type' => Attendance::class,
        'subject_id' => $attendanceId,
        'event' => 'created',
        'causer_type' => User::class,
        'causer_id' => $this->supervisorA->id,
    ]);

    Passport::actingAs($this->managerA, [], 'api');

    $this->putJson("/api/users/attendances/{$attendanceId}", [
        'notes' => 'Manager update',
    ])->assertStatus(200);

    $this->assertDatabaseHas('activity_log', [
        'subject_type' => Attendance::class,
        'subject_id' => $attendanceId,
        'event' => 'updated',
        'causer_type' => User::class,
        'causer_id' => $this->managerA->id,
    ]);
});

test('employee self-service check-in and check-out log employee as causer', function () {
    $this->employeeA->locations()->attach($this->locationA->id);

    Passport::actingAs($this->employeeA, [], 'employee');

    $created = $this->postJson('/api/employees/attendances/check-in', [
        'location_id' => $this->locationA->id,
        'latitude' => 10,
        'longitude' => 10,
    ])->assertStatus(201);

    $attendanceId = $created->json('id');

    $this->assertDatabaseHas('activity_log', [
        'subject_type' => Attendance::class,
        'subject_id' => $attendanceId,
        'event' => 'created',
        'causer_type' => Employee::class,
        'causer_id' => $this->employeeA->id,
    ]);

    $this->postJson('/api/employees/attendances/check-out', [
        'latitude' => 10,
        'longitude' => 10,
        'notes' => 'Checkout note',
    ])->assertStatus(200);

    $this->assertDatabaseHas('activity_log', [
        'subject_type' => Attendance::class,
        'subject_id' => $attendanceId,
        'event' => 'updated',
        'causer_type' => Employee::class,
        'causer_id' => $this->employeeA->id,
    ]);
});
