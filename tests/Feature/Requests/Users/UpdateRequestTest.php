<?php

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
    $permission = Permission::create(['name' => 'edit-users', 'guard_name' => 'api']);
    $adminRole->givePermissionTo($permission);

    // Create admin user for testing
    $this->admin = User::factory()->create();
    $this->admin->assignRole($adminRole);

    // Create target user for updates
    $this->targetUser = User::factory()->create([
        'email' => 'target@example.com',
        'name' => 'Target User',
    ]);

    // Authenticate user with Passport
    Passport::actingAs($this->admin, [], 'api');
});

test('update user request validates email format', function () {
    $response = $this->patchJson("/api/users/users/{$this->targetUser->id}", [
        'email' => 'invalid-email',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

test('update user request validates email uniqueness', function () {
    $otherUser = User::factory()->create(['email' => 'other@test.com']);

    $response = $this->patchJson("/api/users/users/{$this->targetUser->id}", [
        'email' => 'other@test.com',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

test('update user request allows same email for same user', function () {
    $response = $this->patchJson("/api/users/users/{$this->targetUser->id}", [
        'email' => 'target@example.com',
        'name' => 'Updated Name',
    ]);

    $response->assertStatus(200);
});

test('update user request validates password confirmation when provided', function () {
    $response = $this->patchJson("/api/users/users/{$this->targetUser->id}", [
        'password' => 'newpassword123',
        'password_confirmation' => 'different123',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['password']);
});

test('update user request validates password minimum length', function () {
    $response = $this->patchJson("/api/users/users/{$this->targetUser->id}", [
        'password' => 'short',
        'password_confirmation' => 'short',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['password']);
});

test('update user request accepts partial updates', function () {
    $response = $this->patchJson("/api/users/users/{$this->targetUser->id}", [
        'name' => 'Updated Name',
    ]);

    $response->assertStatus(200);

    $this->targetUser->refresh();
    expect($this->targetUser->name)->toBe('Updated Name');
    expect($this->targetUser->email)->toBe('target@example.com'); // unchanged
});

test('update user request accepts valid password update', function () {
    $response = $this->patchJson("/api/users/users/{$this->targetUser->id}", [
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ]);

    $response->assertStatus(200);
});

test('update user request accepts force_password_change', function () {
    $response = $this->patchJson("/api/users/users/{$this->targetUser->id}", [
        'force_password_change' => true,
    ]);

    $response->assertStatus(200);

    $this->targetUser->refresh();
    expect($this->targetUser->force_password_change)->toBeTrue();
});

test('update user request accepts all fields together', function () {
    $response = $this->patchJson("/api/users/users/{$this->targetUser->id}", [
        'name' => 'Completely Updated',
        'email' => 'updated@example.com',
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
        'force_password_change' => false,
    ]);

    $response->assertStatus(200);

    $this->targetUser->refresh();
    expect($this->targetUser->name)->toBe('Completely Updated');
    expect($this->targetUser->email)->toBe('updated@example.com');
    expect($this->targetUser->force_password_change)->toBeFalse();
});
