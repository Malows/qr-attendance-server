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

    $this->admin = User::factory()->create(['organization_unit_id' => null]);
    $this->admin->assignRole(Role::findByName('administrator', 'api'));

    $this->unitA = OrganizationUnit::factory()->create(['name' => 'Unit A']);
    $this->unitB = OrganizationUnit::factory()->create(['name' => 'Unit B']);

    $this->manager = User::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $this->manager->assignRole(Role::findByName('manager', 'api'));

    $this->supervisor = User::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $this->supervisor->assignRole(Role::findByName('supervisor', 'api'));
});

test('admin can list create show and update organization units', function () {
    Passport::actingAs($this->admin, [], 'api');

    $this->getJson('/api/users/organization-units')
        ->assertStatus(200)
        ->assertJsonCount(2)
        ->assertJsonStructure(['*' => ['id', 'name', 'is_active', 'created_at', 'updated_at', 'deleted_at']]);

    $create = $this->postJson('/api/users/organization-units', [
        'name' => 'Unit C',
        'is_active' => true,
    ]);

    $create->assertStatus(201)
        ->assertJsonPath('name', 'Unit C')
        ->assertJsonPath('is_active', true);

    $unitId = $create->json('id');

    $this->getJson("/api/users/organization-units/{$unitId}")
        ->assertStatus(200)
        ->assertJsonPath('id', $unitId);

    $this->putJson("/api/users/organization-units/{$unitId}", [
        'name' => 'Unit C Updated',
        'is_active' => false,
    ])->assertStatus(200)
        ->assertJsonPath('name', 'Unit C Updated')
        ->assertJsonPath('is_active', false);

    $this->assertDatabaseHas('activity_log', [
        'subject_type' => OrganizationUnit::class,
        'subject_id' => $unitId,
        'event' => 'updated',
    ]);
});

test('organization unit validation returns 422', function () {
    Passport::actingAs($this->admin, [], 'api');

    $this->postJson('/api/users/organization-units', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name']);

    $this->postJson('/api/users/organization-units', [
        'name' => 'Bad Active',
        'is_active' => 'not-a-boolean',
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['is_active']);
});

test('manager cannot access organization units', function () {
    Passport::actingAs($this->manager, [], 'api');

    $this->getJson('/api/users/organization-units')->assertStatus(403);
    $this->postJson('/api/users/organization-units', ['name' => 'Nope'])->assertStatus(403);
    $this->getJson("/api/users/organization-units/{$this->unitA->id}")->assertStatus(403);
    $this->putJson("/api/users/organization-units/{$this->unitA->id}", ['name' => 'Nope'])->assertStatus(403);
    $this->deleteJson("/api/users/organization-units/{$this->unitA->id}")->assertStatus(403);
    $this->postJson("/api/users/organization-units/{$this->unitA->id}/restore")->assertStatus(403);
    $this->deleteJson("/api/users/organization-units/{$this->unitA->id}/force")->assertStatus(403);
});

test('supervisor cannot access organization units', function () {
    Passport::actingAs($this->supervisor, [], 'api');

    $this->getJson('/api/users/organization-units')->assertStatus(403);
    $this->postJson('/api/users/organization-units', ['name' => 'Nope'])->assertStatus(403);
    $this->postJson("/api/users/organization-units/{$this->unitA->id}/restore")->assertStatus(403);
    $this->deleteJson("/api/users/organization-units/{$this->unitA->id}/force")->assertStatus(403);
});

test('organization unit soft delete trashed filter and restore', function () {
    Passport::actingAs($this->admin, [], 'api');

    $this->deleteJson("/api/users/organization-units/{$this->unitB->id}")->assertStatus(200);
    expect(OrganizationUnit::find($this->unitB->id))->toBeNull();
    expect(OrganizationUnit::withTrashed()->find($this->unitB->id))->not->toBeNull();

    $this->getJson('/api/users/organization-units')
        ->assertStatus(200)
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $this->unitA->id);

    $this->getJson('/api/users/organization-units?trashed=only')
        ->assertStatus(200)
        ->assertJsonCount(1)
        ->assertJsonPath('0.id', $this->unitB->id);

    $this->getJson('/api/users/organization-units?trashed=with')
        ->assertStatus(200)
        ->assertJsonCount(2);

    $this->getJson('/api/users/organization-units?trashed=deleted')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['trashed']);

    $this->postJson("/api/users/organization-units/{$this->unitB->id}/restore")
        ->assertStatus(200);

    expect(OrganizationUnit::find($this->unitB->id))->not->toBeNull();
    $this->assertDatabaseHas('activity_log', [
        'subject_type' => OrganizationUnit::class,
        'subject_id' => $this->unitB->id,
        'event' => 'restored',
    ]);
});

test('organization unit force delete cascades related records', function () {
    $unit = OrganizationUnit::factory()->create();
    $user = User::factory()->create(['organization_unit_id' => $unit->id]);
    $location = Location::factory()->create(['organization_unit_id' => $unit->id]);
    $employee = Employee::factory()->create(['organization_unit_id' => $unit->id]);
    $attendance = Attendance::factory()->create([
        'employee_id' => $employee->id,
        'location_id' => $location->id,
        'organization_unit_id' => $unit->id,
    ]);

    Passport::actingAs($this->admin, [], 'api');

    $this->deleteJson("/api/users/organization-units/{$unit->id}/force")
        ->assertStatus(200);

    expect(OrganizationUnit::withTrashed()->find($unit->id))->toBeNull();
    expect(User::withTrashed()->find($user->id))->toBeNull();
    expect(Location::withTrashed()->find($location->id))->toBeNull();
    expect(Employee::withTrashed()->find($employee->id))->toBeNull();
    expect(Attendance::find($attendance->id))->toBeNull();
});

test('inactive organization unit does not block access or assignment', function () {
    $unit = OrganizationUnit::factory()->create(['is_active' => false]);
    $manager = User::factory()->create(['organization_unit_id' => $unit->id]);
    $manager->assignRole(Role::findByName('manager', 'api'));
    $location = Location::factory()->create(['organization_unit_id' => $unit->id]);

    Passport::actingAs($manager, [], 'api');

    $this->getJson('/api/users/locations')
        ->assertStatus(200)
        ->assertJsonFragment(['id' => $location->id]);

    Passport::actingAs($this->admin, [], 'api');

    $this->postJson('/api/users/users', [
        'name' => 'Inactive Unit User',
        'email' => 'inactive-unit@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'supervisor',
        'organization_unit_id' => $unit->id,
    ])->assertStatus(201);
});
