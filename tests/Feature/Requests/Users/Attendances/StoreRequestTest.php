<?php

use App\Models\Employee;
use App\Models\Location;
use App\Models\OrganizationUnit;
use App\Models\User;
use Laravel\Passport\Passport;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);

    $this->managerRole = Role::findByName('manager', 'api');
    $this->unitA = OrganizationUnit::factory()->create();
    $this->unitB = OrganizationUnit::factory()->create();
});

test('store attendance request denies users without create permission', function () {
    $user = User::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $employee = Employee::factory()->create([
        'user_id' => $user->id,
        'organization_unit_id' => $this->unitA->id,
    ]);
    $location = Location::factory()->create([
        'user_id' => $user->id,
        'organization_unit_id' => $this->unitA->id,
    ]);

    Passport::actingAs($user, [], 'api');

    $response = $this->postJson('/api/users/attendances', [
        'employee_id' => $employee->id,
        'location_id' => $location->id,
        'check_in' => now()->toDateTimeString(),
    ]);

    $response->assertStatus(403);
});

test('store attendance request denies employee from another organization unit', function () {
    $user = User::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $user->assignRole($this->managerRole);

    $employee = Employee::factory()->create(['organization_unit_id' => $this->unitB->id]);
    $location = Location::factory()->create(['organization_unit_id' => $this->unitA->id]);

    Passport::actingAs($user, [], 'api');

    $response = $this->postJson('/api/users/attendances', [
        'employee_id' => $employee->id,
        'location_id' => $location->id,
        'check_in' => now()->toDateTimeString(),
    ]);

    $response->assertStatus(403);
});

test('store attendance request denies location from another organization unit', function () {
    $user = User::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $user->assignRole($this->managerRole);

    $employee = Employee::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $location = Location::factory()->create(['organization_unit_id' => $this->unitB->id]);

    Passport::actingAs($user, [], 'api');

    $response = $this->postJson('/api/users/attendances', [
        'employee_id' => $employee->id,
        'location_id' => $location->id,
        'check_in' => now()->toDateTimeString(),
    ]);

    $response->assertStatus(403);
});

test('store attendance request validates boundaries and order', function () {
    $user = User::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $user->assignRole($this->managerRole);

    $employee = Employee::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $location = Location::factory()->create(['organization_unit_id' => $this->unitA->id]);

    Passport::actingAs($user, [], 'api');

    $response = $this->postJson('/api/users/attendances', [
        'employee_id' => $employee->id,
        'location_id' => $location->id,
        'check_in' => now()->toDateTimeString(),
        'check_out' => now()->subHour()->toDateTimeString(),
        'check_in_latitude' => 120,
        'check_in_longitude' => 200,
        'check_out_latitude' => -120,
        'check_out_longitude' => -200,
        'notes' => str_repeat('a', 1001),
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors([
            'check_out',
            'check_in_latitude',
            'check_in_longitude',
            'check_out_latitude',
            'check_out_longitude',
            'notes',
        ]);
});
