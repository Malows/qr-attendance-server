<?php

use App\Models\OrganizationUnit;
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
    $organizationUnit = OrganizationUnit::factory()->create();

    $user = (new CreateUserAction)->execute([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'role' => 'supervisor',
        'organization_unit_id' => $organizationUnit->id,
    ]);

    expect($user)->toBeInstanceOf(User::class);
    expect($user->name)->toBe('Test User');
    expect($user->email)->toBe('test@example.com');
    expect($user->organization_unit_id)->toBe($organizationUnit->id);
    expect($user->hasRole('supervisor'))->toBeTrue();
    expect($user->email_verified_at)->not->toBeNull();
});

test('creates user with default supervisor role', function () {
    $organizationUnit = OrganizationUnit::factory()->create();

    $user = (new CreateUserAction)->execute([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'organization_unit_id' => $organizationUnit->id,
    ]);

    expect($user->hasRole('supervisor'))->toBeTrue();
    expect($user->organization_unit_id)->toBe($organizationUnit->id);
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
    $admin = User::factory()->create(['organization_unit_id' => null]);
    $admin->assignRole($this->adminRole);

    User::factory()->create(['name' => 'John Doe']);
    User::factory()->create(['name' => 'Jane Smith']);

    $results = (new ListUsersAction(new UserQuery))->execute($admin, ['search' => 'John']);

    expect($results)->toHaveCount(1);
    expect($results->first()->name)->toBe('John Doe');
});

test('lists users with role filter', function () {
    $admin = User::factory()->create(['organization_unit_id' => null]);
    $admin->assignRole($this->adminRole);

    $user1 = User::factory()->create();
    $user1->assignRole($this->adminRole);

    $user2 = User::factory()->create();
    $user2->assignRole($this->managerRole);

    $results = (new ListUsersAction(new UserQuery))->execute($admin, ['role' => 'administrator']);

    expect($results)->toHaveCount(2);
    expect($results->pluck('id')->all())->toContain($admin->id, $user1->id);
});
