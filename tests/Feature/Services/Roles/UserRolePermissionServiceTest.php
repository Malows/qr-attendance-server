<?php

use App\Models\User;
use App\Services\Roles\UserRolePermissionService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->adminRole = Role::create(['name' => 'administrator', 'guard_name' => 'api']);
    $this->managerRole = Role::create(['name' => 'manager', 'guard_name' => 'api']);
    $this->supervisorRole = Role::create(['name' => 'supervisor', 'guard_name' => 'api']);

    $this->viewPermission = Permission::create(['name' => 'view-users', 'guard_name' => 'api']);

    $this->service = new UserRolePermissionService;
});

test('assigns role to user', function () {
    $user = User::factory()->create();

    $updatedUser = $this->service->assignRole($user, 'manager');

    expect($updatedUser->hasRole('manager'))->toBeTrue();
});

test('removes role from user', function () {
    $user = User::factory()->create();
    $user->assignRole($this->managerRole);

    $updatedUser = $this->service->removeRole($user, 'manager');

    expect($updatedUser->hasRole('manager', 'api'))->toBeFalse();
});

test('syncs roles for user', function () {
    $user = User::factory()->create();
    $user->assignRole($this->supervisorRole);

    $updatedUser = $this->service->syncRoles($user, ['manager', 'supervisor']);

    expect($updatedUser->hasRole('manager'))->toBeTrue();
    expect($updatedUser->hasRole('supervisor', 'api'))->toBeTrue();
});

test('gives permission to user', function () {
    $user = User::factory()->create();

    $updatedUser = $this->service->givePermission($user, 'view-users');

    expect($updatedUser->hasPermissionTo('view-users'))->toBeTrue();
});

test('revokes permission from user', function () {
    $user = User::factory()->create();
    $user->givePermissionTo($this->viewPermission);

    $updatedUser = $this->service->revokePermission($user, 'view-users');

    expect($updatedUser->hasPermissionTo('view-users', 'api'))->toBeFalse();
});
