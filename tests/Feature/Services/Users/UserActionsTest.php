<?php

use App\Models\User;
use App\Services\Users\CreateUserAction;
use App\Services\Users\ListUsersAction;
use App\Services\Users\Queries\UserQuery;
use App\Services\Users\UpdateUserAction;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->adminRole = Role::create(['name' => 'administrator', 'guard_name' => 'api']);
    $this->managerRole = Role::create(['name' => 'manager', 'guard_name' => 'api']);
    $this->supervisorRole = Role::create(['name' => 'supervisor', 'guard_name' => 'api']);

    $this->viewPermission = Permission::create(['name' => 'view-users', 'guard_name' => 'api']);
    $this->createPermission = Permission::create(['name' => 'create-users', 'guard_name' => 'api']);

    $this->adminRole->givePermissionTo([$this->viewPermission, $this->createPermission]);
});

test('creates user with role assignment', function () {
    $user = (new CreateUserAction)->execute([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'role' => 'supervisor',
    ]);

    expect($user)->toBeInstanceOf(User::class);
    expect($user->name)->toBe('Test User');
    expect($user->email)->toBe('test@example.com');
    expect($user->hasRole('supervisor'))->toBeTrue();
    expect($user->email_verified_at)->not->toBeNull();
});

test('creates user with default supervisor role', function () {
    $user = (new CreateUserAction)->execute([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
    ]);

    expect($user->hasRole('supervisor'))->toBeTrue();
});

test('updates user without password change', function () {
    $user = User::factory()->create();

    $updatedUser = (new UpdateUserAction)->execute($user, [
        'name' => 'Updated Name',
        'email' => 'updated@example.com',
    ]);

    expect($updatedUser->name)->toBe('Updated Name');
    expect($updatedUser->email)->toBe('updated@example.com');
});

test('updates user with password change', function () {
    $user = User::factory()->create();
    $oldPassword = $user->password;

    $updatedUser = (new UpdateUserAction)->execute($user, [
        'name' => 'Updated Name',
        'password' => 'newpassword123',
    ]);

    expect($updatedUser->name)->toBe('Updated Name');
    expect($updatedUser->password)->not->toBe($oldPassword);
});

test('lists users with search filter', function () {
    User::factory()->create(['name' => 'John Doe']);
    User::factory()->create(['name' => 'Jane Smith']);

    $results = (new ListUsersAction(new UserQuery))->execute(['search' => 'John']);

    expect($results)->toHaveCount(1);
    expect($results->first()->name)->toBe('John Doe');
});

test('lists users with role filter', function () {
    $user1 = User::factory()->create();
    $user1->assignRole($this->adminRole);

    $user2 = User::factory()->create();
    $user2->assignRole($this->managerRole);

    $results = (new ListUsersAction(new UserQuery))->execute(['role' => 'administrator']);

    expect($results)->toHaveCount(1);
    expect($results->first()->id)->toBe($user1->id);
});
