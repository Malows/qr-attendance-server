<?php

use App\Models\User;
use App\Services\UserService;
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

    // Assign permissions to roles
    $this->adminRole->givePermissionTo([$this->viewPermission, $this->createPermission]);

    $this->service = new UserService;
});

test('creates user with role assignment', function () {
    $userData = [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'role' => 'supervisor',
    ];

    $user = $this->service->createUser($userData);

    expect($user)->toBeInstanceOf(User::class);
    expect($user->name)->toBe('Test User');
    expect($user->email)->toBe('test@example.com');
    expect($user->hasRole('supervisor'))->toBeTrue();
    expect($user->email_verified_at)->not->toBeNull();
});

test('creates user with default supervisor role', function () {
    $userData = [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
    ];

    $user = $this->service->createUser($userData);

    expect($user->hasRole('supervisor'))->toBeTrue();
});

test('updates user without password change', function () {
    $user = User::factory()->create();
    $updateData = [
        'name' => 'Updated Name',
        'email' => 'updated@example.com',
    ];

    $updatedUser = $this->service->updateUser($user, $updateData);

    expect($updatedUser->name)->toBe('Updated Name');
    expect($updatedUser->email)->toBe('updated@example.com');
});

test('updates user with password change', function () {
    $user = User::factory()->create();
    $oldPassword = $user->password;
    $updateData = [
        'name' => 'Updated Name',
        'password' => 'newpassword123',
    ];

    $updatedUser = $this->service->updateUser($user, $updateData);

    expect($updatedUser->name)->toBe('Updated Name');
    expect($updatedUser->password)->not->toBe($oldPassword);
});

test('builds users query with search filter', function () {
    User::factory()->create(['name' => 'John Doe']);
    User::factory()->create(['name' => 'Jane Smith']);

    $query = $this->service->getUsersQuery(['search' => 'John']);

    $results = $query->get();
    expect($results)->toHaveCount(1);
    expect($results->first()->name)->toBe('John Doe');
});

test('builds users query with role filter', function () {
    $user1 = User::factory()->create();
    $user1->assignRole($this->adminRole);

    $user2 = User::factory()->create();
    $user2->assignRole($this->managerRole);

    $query = $this->service->getUsersQuery(['role' => 'administrator']);

    $results = $query->get();
    expect($results)->toHaveCount(1);
    expect($results->first()->id)->toBe($user1->id);
});
