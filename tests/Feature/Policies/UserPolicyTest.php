<?php

use App\Models\User;
use Laravel\Passport\Passport;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    // Create roles
    $this->adminRole = Role::create(['name' => 'administrator', 'guard_name' => 'api']);
    $this->managerRole = Role::create(['name' => 'manager', 'guard_name' => 'api']);
    $this->supervisorRole = Role::create(['name' => 'supervisor', 'guard_name' => 'api']);

    // Create permissions
    $this->viewPermission = Permission::create(['name' => 'view-users', 'guard_name' => 'api']);
    $this->createPermission = Permission::create(['name' => 'create-users', 'guard_name' => 'api']);
    $this->editPermission = Permission::create(['name' => 'edit-users', 'guard_name' => 'api']);
    $this->deletePermission = Permission::create(['name' => 'delete-users', 'guard_name' => 'api']);

    // Assign permissions to roles
    $this->adminRole->givePermissionTo([
        $this->viewPermission,
        $this->createPermission,
        $this->editPermission,
        $this->deletePermission,
    ]);

    $this->managerRole->givePermissionTo([
        $this->viewPermission,
    ]);

    // Create users
    $this->admin = User::factory()->create();
    $this->admin->assignRole($this->adminRole);

    $this->manager = User::factory()->create();
    $this->manager->assignRole($this->managerRole);

    $this->supervisor = User::factory()->create();
    $this->supervisor->assignRole($this->supervisorRole);

    $this->regularUser = User::factory()->create();
});

test('admin can view any users', function () {
    Passport::actingAs($this->admin, [], 'api');

    $response = $this->getJson('/api/users/users');

    $response->assertStatus(200);
});

test('user without permission cannot view any users', function () {
    Passport::actingAs($this->regularUser, [], 'api');

    $response = $this->getJson('/api/users/users');

    $response->assertStatus(403);
});

test('user can view their own profile', function () {
    Passport::actingAs($this->regularUser, [], 'api');

    $response = $this->getJson("/api/users/users/{$this->regularUser->id}");

    $response->assertStatus(200)
        ->assertJson([
            'user' => [
                'id' => $this->regularUser->id,
                'email' => $this->regularUser->email,
            ],
        ]);
});

test('user with permission can view other users', function () {
    Passport::actingAs($this->manager, [], 'api');

    $response = $this->getJson("/api/users/users/{$this->supervisor->id}");

    $response->assertStatus(200);
});

test('user without permission cannot view other users', function () {
    Passport::actingAs($this->regularUser, [], 'api');

    $response = $this->getJson("/api/users/users/{$this->supervisor->id}");

    $response->assertStatus(403);
});

test('admin can create users', function () {
    Passport::actingAs($this->admin, [], 'api');

    $response = $this->postJson('/api/users/users', [
        'name' => 'New User',
        'email' => 'newuser@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(201);
});

test('user without permission cannot create users', function () {
    Passport::actingAs($this->supervisor, [], 'api');

    $response = $this->postJson('/api/users/users', [
        'name' => 'New User',
        'email' => 'newuser@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(403);
});

test('user can update their own profile', function () {
    Passport::actingAs($this->regularUser, [], 'api');

    $response = $this->patchJson("/api/users/users/{$this->regularUser->id}", [
        'name' => 'Updated Name',
    ]);

    $response->assertStatus(200);

    $this->regularUser->refresh();
    expect($this->regularUser->name)->toBe('Updated Name');
});

test('admin can update other users', function () {
    Passport::actingAs($this->admin, [], 'api');

    $response = $this->patchJson("/api/users/users/{$this->supervisor->id}", [
        'name' => 'Updated Supervisor',
    ]);

    $response->assertStatus(200);

    $this->supervisor->refresh();
    expect($this->supervisor->name)->toBe('Updated Supervisor');
});

test('user without permission cannot update other users', function () {
    Passport::actingAs($this->regularUser, [], 'api');

    $response = $this->patchJson("/api/users/users/{$this->supervisor->id}", [
        'name' => 'Hacked Name',
    ]);

    $response->assertStatus(403);
});

test('admin can delete other users', function () {
    Passport::actingAs($this->admin, [], 'api');

    $userToDelete = User::factory()->create();

    $response = $this->deleteJson("/api/users/users/{$userToDelete->id}");

    $response->assertStatus(200);

    expect(User::withTrashed()->find($userToDelete->id)->trashed())->toBeTrue();
});

test('user cannot delete themselves', function () {
    Passport::actingAs($this->admin, [], 'api');

    $response = $this->deleteJson("/api/users/users/{$this->admin->id}");

    $response->assertStatus(403);
});

test('user without permission cannot delete users', function () {
    Passport::actingAs($this->supervisor, [], 'api');

    $response = $this->deleteJson("/api/users/users/{$this->regularUser->id}");

    $response->assertStatus(403);
});

test('admin can restore deleted users', function () {
    Passport::actingAs($this->admin, [], 'api');

    $userToRestore = User::factory()->create();
    $userToRestore->delete();

    $response = $this->postJson("/api/users/users/{$userToRestore->id}/restore");

    $response->assertStatus(200);

    $userToRestore->refresh();
    expect($userToRestore->trashed())->toBeFalse();
});

test('user without permission cannot restore users', function () {
    Passport::actingAs($this->supervisor, [], 'api');

    $userToRestore = User::factory()->create();
    $userToRestore->delete();

    $response = $this->postJson("/api/users/users/{$userToRestore->id}/restore");

    $response->assertStatus(403);
});

test('admin can force delete users', function () {
    Passport::actingAs($this->admin, [], 'api');

    $userToDelete = User::factory()->create();
    $userId = $userToDelete->id;
    $userToDelete->delete();

    $response = $this->deleteJson("/api/users/users/{$userId}/force");

    $response->assertStatus(200);

    expect(User::withTrashed()->find($userId))->toBeNull();
});

test('user cannot force delete themselves', function () {
    Passport::actingAs($this->admin, [], 'api');

    $this->admin->delete();

    $response = $this->deleteJson("/api/users/users/{$this->admin->id}/force");

    $response->assertStatus(403);
});

test('user without permission cannot force delete users', function () {
    Passport::actingAs($this->supervisor, [], 'api');

    $userToDelete = User::factory()->create();
    $userToDelete->delete();

    $response = $this->deleteJson("/api/users/users/{$userToDelete->id}/force");

    $response->assertStatus(403);
});
