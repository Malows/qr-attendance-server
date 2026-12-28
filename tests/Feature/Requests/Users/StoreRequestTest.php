<?php

use App\Models\OrganizationUnit;
use App\Models\User;
use Laravel\Passport\Passport;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    // Create roles and permissions
    $adminRole = Role::create(['name' => 'administrator', 'guard_name' => 'api']);
    $managerRole = Role::create(['name' => 'manager', 'guard_name' => 'api']);
    $supervisorRole = Role::create(['name' => 'supervisor', 'guard_name' => 'api']);

    // Create basic permissions
    $permission = Permission::create(['name' => 'create-users', 'guard_name' => 'api']);
    $adminRole->givePermissionTo($permission);

    // Create admin user for testing
    $this->admin = User::factory()->create(['organization_unit_id' => null]);
    $this->admin->assignRole($adminRole);
    $this->organizationUnit = OrganizationUnit::factory()->create();

    // Authenticate user with Passport
    Passport::actingAs($this->admin, [], 'api');
});

test('store user request validates required fields', function () {
    $response = $this->postJson('/api/users/users', []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'email', 'password']);
});

test('store user request validates email format', function () {
    $response = $this->postJson('/api/users/users', [
        'name' => 'Test User',
        'email' => 'invalid-email',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

test('store user request validates email uniqueness', function () {
    $existingUser = User::factory()->create(['email' => 'existing@test.com']);

    $response = $this->postJson('/api/users/users', [
        'name' => 'Test User',
        'email' => 'existing@test.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

test('store user request validates password confirmation', function () {
    $response = $this->postJson('/api/users/users', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'different123',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['password']);
});

test('store user request validates password minimum length', function () {
    $response = $this->postJson('/api/users/users', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'short',
        'password_confirmation' => 'short',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['password']);
});

test('store user request accepts valid data', function () {
    $response = $this->postJson('/api/users/users', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'organization_unit_id' => $this->organizationUnit->id,
    ]);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'user' => ['id', 'name', 'email'],
            'message',
        ]);

    expect(User::where('email', 'test@example.com')->exists())->toBeTrue();
});

test('store user request accepts force_password_change', function () {
    $response = $this->postJson('/api/users/users', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'organization_unit_id' => $this->organizationUnit->id,
        'force_password_change' => true,
    ]);

    $response->assertStatus(201);

    $user = User::where('email', 'test@example.com')->first();
    expect($user->force_password_change)->toBeTrue();
});

test('store user request requires organization unit for non-administrator', function () {
    $response = $this->postJson('/api/users/users', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'supervisor',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['organization_unit_id']);
});

test('store user request allows administrator without organization unit', function () {
    $response = $this->postJson('/api/users/users', [
        'name' => 'Another Admin',
        'email' => 'admin2@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'administrator',
    ]);

    $response->assertStatus(201);

    $user = User::where('email', 'admin2@example.com')->first();
    expect($user->organization_unit_id)->toBeNull();
    expect($user->hasRole('administrator', 'api'))->toBeTrue();
});

test('store user request rejects soft deleted organization unit', function () {
    $deletedUnit = OrganizationUnit::factory()->create();
    $deletedUnit->delete();

    $response = $this->postJson('/api/users/users', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'organization_unit_id' => $deletedUnit->id,
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['organization_unit_id']);
});
