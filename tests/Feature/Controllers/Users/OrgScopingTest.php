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

    $this->locationA = Location::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $this->locationB = Location::factory()->create(['organization_unit_id' => $this->unitB->id]);

    $this->employeeA = Employee::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $this->employeeB = Employee::factory()->create(['organization_unit_id' => $this->unitB->id]);

    $this->attendanceA = Attendance::factory()->create([
        'employee_id' => $this->employeeA->id,
        'location_id' => $this->locationA->id,
        'organization_unit_id' => $this->unitA->id,
    ]);
    $this->attendanceB = Attendance::factory()->create([
        'employee_id' => $this->employeeB->id,
        'location_id' => $this->locationB->id,
        'organization_unit_id' => $this->unitB->id,
    ]);
});

test('manager and supervisor listings are isolated by organization unit', function (callable $actorFactory) {
    $actor = $actorFactory($this);

    Passport::actingAs($actor, [], 'api');

    $locations = $this->getJson('/api/users/locations')->assertStatus(200)->json();
    expect(collect($locations)->pluck('id')->all())->toBe([$this->locationA->id]);

    $employees = $this->getJson('/api/users/employees')->assertStatus(200)->json();
    expect(collect($employees)->pluck('id')->all())->toBe([$this->employeeA->id]);

    $attendances = $this->getJson('/api/users/attendances')->assertStatus(200)->json();
    expect(collect($attendances)->pluck('id')->all())->toBe([$this->attendanceA->id]);
})->with([
    'manager' => fn ($test) => $test->managerA,
    'supervisor' => fn ($test) => $test->supervisorA,
]);

test('manager and supervisor get 403 on cross-unit direct access', function (callable $actorFactory) {
    $actor = $actorFactory($this);

    Passport::actingAs($actor, [], 'api');

    $this->getJson("/api/users/locations/{$this->locationB->id}")->assertStatus(403);
    $this->putJson("/api/users/locations/{$this->locationB->id}", ['name' => 'Hacked'])->assertStatus(403);
    $this->getJson("/api/users/employees/{$this->employeeB->id}")->assertStatus(403);
    $this->putJson("/api/users/employees/{$this->employeeB->id}", ['first_name' => 'Hacked'])->assertStatus(403);
    $this->getJson("/api/users/attendances/{$this->attendanceB->id}")->assertStatus(403);
    $this->putJson("/api/users/attendances/{$this->attendanceB->id}", ['notes' => 'Hacked'])->assertStatus(403);
})->with([
    'manager' => fn ($test) => $test->managerA,
    'supervisor' => fn ($test) => $test->supervisorA,
]);

test('administrator can filter by organization unit and sees all by default', function () {
    Passport::actingAs($this->admin, [], 'api');

    $this->getJson('/api/users/locations')
        ->assertStatus(200)
        ->assertJsonCount(2);

    $filtered = $this->getJson("/api/users/locations?organization_unit_id={$this->unitB->id}")
        ->assertStatus(200)
        ->json();

    expect(collect($filtered)->pluck('id')->all())->toBe([$this->locationB->id]);

    $this->assertContains('organization_unit_id', array_keys($filtered[0]));
});

test('non-admin unit filter and trash parameters are blocked', function (callable $actorFactory) {
    $actor = $actorFactory($this);

    Passport::actingAs($actor, [], 'api');

    $this->getJson("/api/users/locations?organization_unit_id={$this->unitB->id}")
        ->assertStatus(403);

    $this->getJson("/api/users/locations?organization_unit_id={$this->unitA->id}")
        ->assertStatus(200);

    $this->getJson('/api/users/locations?trashed=only')->assertStatus(403);
    $this->getJson('/api/users/locations?trashed=with')->assertStatus(403);
    $this->getJson('/api/users/employees?trashed=only')->assertStatus(403);
    $this->getJson('/api/users/attendances?trashed=only')->assertStatus(403);
})->with([
    'manager' => fn ($test) => $test->managerA,
    'supervisor' => fn ($test) => $test->supervisorA,
]);

test('admin trashed filter validation and listing for soft deletable resources', function () {
    Passport::actingAs($this->admin, [], 'api');

    $this->locationA->delete();
    $this->employeeA->delete();

    $this->getJson('/api/users/locations?trashed=deleted')->assertStatus(422);
    $this->getJson('/api/users/locations?trashed=only')
        ->assertStatus(200)
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $this->locationA->id);
    $this->getJson('/api/users/locations?trashed=with')
        ->assertStatus(200)
        ->assertJsonCount(2);
    $this->getJson('/api/users/employees?trashed=only')
        ->assertStatus(200)
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $this->employeeA->id);
});

test('admin can restore and force delete locations and employees with audit', function () {
    Passport::actingAs($this->admin, [], 'api');

    $this->locationA->delete();
    $this->postJson("/api/users/locations/{$this->locationA->id}/restore")
        ->assertStatus(200);
    expect($this->locationA->fresh()->trashed())->toBeFalse();

    $this->employeeA->delete();
    $this->postJson("/api/users/employees/{$this->employeeA->id}/restore")
        ->assertStatus(200);
    expect($this->employeeA->fresh()->trashed())->toBeFalse();

    $this->assertDatabaseHas('activity_log', [
        'subject_type' => Location::class,
        'subject_id' => $this->locationA->id,
        'event' => 'restored',
    ]);
    $this->assertDatabaseHas('activity_log', [
        'subject_type' => Employee::class,
        'subject_id' => $this->employeeA->id,
        'event' => 'restored',
    ]);

    $locationId = $this->locationB->id;
    $this->locationB->delete();
    $this->deleteJson("/api/users/locations/{$locationId}/force")->assertStatus(200);
    expect(Location::withTrashed()->find($locationId))->toBeNull();

    $employeeId = $this->employeeB->id;
    $this->employeeB->delete();
    $this->deleteJson("/api/users/employees/{$employeeId}/force")->assertStatus(200);
    expect(Employee::withTrashed()->find($employeeId))->toBeNull();

    $this->assertDatabaseHas('activity_log', [
        'subject_type' => Location::class,
        'subject_id' => $locationId,
        'event' => 'deleted',
    ]);
    $this->assertDatabaseHas('activity_log', [
        'subject_type' => Employee::class,
        'subject_id' => $employeeId,
        'event' => 'deleted',
    ]);
});

test('non-admin cannot restore or force delete locations or employees', function (callable $actorFactory) {
    $actor = $actorFactory($this);

    Passport::actingAs($actor, [], 'api');

    $this->postJson("/api/users/locations/{$this->locationA->id}/restore")->assertStatus(403);
    $this->deleteJson("/api/users/locations/{$this->locationA->id}/force")->assertStatus(403);
    $this->postJson("/api/users/employees/{$this->employeeA->id}/restore")->assertStatus(403);
    $this->deleteJson("/api/users/employees/{$this->employeeA->id}/force")->assertStatus(403);
})->with([
    'manager' => fn ($test) => $test->managerA,
    'supervisor' => fn ($test) => $test->supervisorA,
]);

test('manager can crud locations and employees only in own unit', function () {
    Passport::actingAs($this->managerA, [], 'api');

    $location = $this->postJson('/api/users/locations', [
        'name' => 'Manager Location',
        'is_active' => true,
    ])->assertStatus(201)
        ->assertJsonPath('organization_unit_id', $this->unitA->id);

    $this->putJson("/api/users/locations/{$location->json('id')}", [
        'name' => 'Manager Location Updated',
    ])->assertStatus(200);

    $this->deleteJson("/api/users/locations/{$location->json('id')}")->assertStatus(200);

    $employee = $this->postJson('/api/users/employees', [
        'first_name' => 'Manager',
        'last_name' => 'Employee',
        'email' => 'manager-employee@example.com',
        'employee_code' => 'MGR-EMP-001',
    ])->assertStatus(201)
        ->assertJsonPath('organization_unit_id', $this->unitA->id);

    $this->putJson("/api/users/employees/{$employee->json('id')}", [
        'first_name' => 'Updated',
    ])->assertStatus(200);

    $this->postJson('/api/users/locations', [
        'name' => 'Cross Unit',
        'organization_unit_id' => $this->unitB->id,
    ])->assertStatus(403);

    $this->postJson('/api/users/employees', [
        'organization_unit_id' => $this->unitB->id,
        'first_name' => 'Cross',
        'last_name' => 'Unit',
        'email' => 'cross@example.com',
        'employee_code' => 'CROSS-1',
    ])->assertStatus(403);
});

test('manager without organization unit is rejected on create location and employee', function () {
    $manager = User::factory()->create(['organization_unit_id' => null]);
    $manager->assignRole(Role::findByName('manager', 'api'));

    Passport::actingAs($manager, [], 'api');

    $this->postJson('/api/users/locations', ['name' => 'No Unit'])
        ->assertStatus(403);

    $this->postJson('/api/users/employees', [
        'first_name' => 'No',
        'last_name' => 'Unit',
        'email' => 'no-unit-manager@example.com',
        'employee_code' => 'NO-UNIT-MGR',
    ])->assertStatus(403);
});

test('manager without organization unit is rejected on create attendance', function () {
    $manager = User::factory()->create(['organization_unit_id' => null]);
    $manager->assignRole(Role::findByName('manager', 'api'));

    Passport::actingAs($manager, [], 'api');

    $this->postJson('/api/users/attendances', [
        'employee_id' => $this->employeeA->id,
        'location_id' => $this->locationA->id,
        'check_in' => now()->toDateTimeString(),
    ])->assertStatus(403);
});

test('supervisor cannot create edit or delete locations or employees', function () {
    Passport::actingAs($this->supervisorA, [], 'api');

    $this->getJson("/api/users/locations/{$this->locationA->id}")->assertStatus(200);
    $this->getJson("/api/users/employees/{$this->employeeA->id}")->assertStatus(200);

    $this->postJson('/api/users/locations', ['name' => 'Nope'])->assertStatus(403);
    $this->putJson("/api/users/locations/{$this->locationA->id}", ['name' => 'Nope'])->assertStatus(403);
    $this->deleteJson("/api/users/locations/{$this->locationA->id}")->assertStatus(403);
    $this->postJson('/api/users/employees', [
        'first_name' => 'Nope',
        'last_name' => 'Nope',
        'email' => 'nope@example.com',
        'employee_code' => 'NOPE',
    ])->assertStatus(403);
});

test('admin must specify organization unit when creating locations and employees', function () {
    Passport::actingAs($this->admin, [], 'api');

    $this->postJson('/api/users/locations', ['name' => 'No Unit'])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['organization_unit_id']);

    $this->postJson('/api/users/employees', [
        'first_name' => 'No',
        'last_name' => 'Unit',
        'email' => 'no-unit@example.com',
        'employee_code' => 'NO-UNIT',
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['organization_unit_id']);

    $deletedUnit = OrganizationUnit::factory()->create();
    $deletedUnit->delete();

    $this->postJson('/api/users/locations', [
        'name' => 'Deleted Unit Location',
        'organization_unit_id' => $deletedUnit->id,
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['organization_unit_id']);
});

test('organization unit is immutable in location employee and attendance updates', function () {
    Passport::actingAs($this->admin, [], 'api');

    $this->putJson("/api/users/locations/{$this->locationA->id}", [
        'name' => 'Still Unit A',
        'organization_unit_id' => $this->unitB->id,
    ])->assertStatus(200);
    expect($this->locationA->fresh()->organization_unit_id)->toBe($this->unitA->id);

    $this->putJson("/api/users/employees/{$this->employeeA->id}", [
        'first_name' => 'Still Unit A',
        'organization_unit_id' => $this->unitB->id,
    ])->assertStatus(200);
    expect($this->employeeA->fresh()->organization_unit_id)->toBe($this->unitA->id);

    $this->putJson("/api/users/attendances/{$this->attendanceA->id}", [
        'notes' => 'Still Unit A',
        'organization_unit_id' => $this->unitB->id,
    ])->assertStatus(200);
    expect($this->attendanceA->fresh()->organization_unit_id)->toBe($this->unitA->id);
});

test('admin can reassign user organization unit', function () {
    Passport::actingAs($this->admin, [], 'api');

    $this->putJson("/api/users/users/{$this->managerA->id}", [
        'organization_unit_id' => $this->unitB->id,
    ])->assertStatus(200);

    expect($this->managerA->fresh()->organization_unit_id)->toBe($this->unitB->id);
});

test('admin cannot leave a non-administrator user without organization unit on update', function () {
    Passport::actingAs($this->admin, [], 'api');

    $this->putJson("/api/users/users/{$this->managerA->id}", [
        'organization_unit_id' => null,
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['organization_unit_id']);

    expect($this->managerA->fresh()->organization_unit_id)->toBe($this->unitA->id);

    $this->putJson("/api/users/users/{$this->managerA->id}", [
        'role' => 'administrator',
        'organization_unit_id' => null,
    ])->assertStatus(200);

    expect($this->managerA->fresh()->organization_unit_id)->toBeNull();
    expect($this->managerA->fresh()->hasRole('administrator', 'api'))->toBeTrue();
});

test('admin can filter users by organization unit and trashed records', function () {
    Passport::actingAs($this->admin, [], 'api');

    $userB = User::factory()->create(['organization_unit_id' => $this->unitB->id]);
    $deletedUser = User::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $deletedUser->delete();

    $filtered = $this->getJson("/api/users/users?organization_unit_id={$this->unitB->id}")
        ->assertStatus(200)
        ->json();

    expect(collect($filtered)->every(fn ($user) => $user['organization_unit_id'] === $this->unitB->id))->toBeTrue();
    expect(collect($filtered)->pluck('id')->all())->toContain($userB->id);

    $this->getJson('/api/users/users?trashed=only')
        ->assertStatus(200)
        ->assertJsonFragment(['id' => $deletedUser->id]);

    $this->getJson('/api/users/users?trashed=with')
        ->assertStatus(200)
        ->assertJsonFragment(['id' => $deletedUser->id])
        ->assertJsonFragment(['id' => $userB->id]);
});

test('role assignment requires organization unit for non-administrator roles', function () {
    Passport::actingAs($this->admin, [], 'api');

    $unitless = User::factory()->create(['organization_unit_id' => null]);

    $this->postJson("/api/users/manage/{$unitless->id}/assign-role", [
        'role' => 'manager',
    ])->assertStatus(422);

    $this->postJson("/api/users/manage/{$unitless->id}/sync-roles", [
        'roles' => ['supervisor'],
    ])->assertStatus(422);

    $this->postJson("/api/users/manage/{$unitless->id}/assign-role", [
        'role' => 'administrator',
    ])->assertStatus(200);

    expect($unitless->fresh()->hasRole('administrator', 'api'))->toBeTrue();
});
