<?php

use App\Models\User;
use App\Services\Audit\ActivityLogger;
use App\Services\Roles\AssignRoleAction;
use App\Services\Roles\GivePermissionAction;
use App\Services\Roles\RemoveRoleAction;
use App\Services\Roles\RevokePermissionAction;
use App\Services\Roles\SyncRolesAction;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->adminRole = Role::create(['name' => 'administrator', 'guard_name' => 'api']);
    $this->managerRole = Role::create(['name' => 'manager', 'guard_name' => 'api']);
    $this->supervisorRole = Role::create(['name' => 'supervisor', 'guard_name' => 'api']);

    $this->viewPermission = Permission::create(['name' => 'view-users', 'guard_name' => 'api']);
});

test('assigns role to user', function () {
    $user = User::factory()->create();

    $updatedUser = (new AssignRoleAction(new ActivityLogger))->execute($user, 'manager');

    expect($updatedUser->hasRole('manager'))->toBeTrue();
});

test('removes role from user', function () {
    $user = User::factory()->create();
    $user->assignRole($this->managerRole);

    $updatedUser = (new RemoveRoleAction(new ActivityLogger))->execute($user, 'manager');

    expect($updatedUser->hasRole('manager', 'api'))->toBeFalse();
});

test('syncs roles for user', function () {
    $user = User::factory()->create();
    $user->assignRole($this->supervisorRole);

    $updatedUser = (new SyncRolesAction(new ActivityLogger))->execute($user, ['manager', 'supervisor']);

    expect($updatedUser->hasRole('manager'))->toBeTrue();
    expect($updatedUser->hasRole('supervisor', 'api'))->toBeTrue();
});

test('gives permission to user', function () {
    $user = User::factory()->create();

    $updatedUser = (new GivePermissionAction(new ActivityLogger))->execute($user, 'view-users');

    expect($updatedUser->hasPermissionTo('view-users'))->toBeTrue();
});

test('revokes permission from user', function () {
    $user = User::factory()->create();
    $user->givePermissionTo($this->viewPermission);

    $updatedUser = (new RevokePermissionAction(new ActivityLogger))->execute($user, 'view-users');

    expect($updatedUser->hasPermissionTo('view-users', 'api'))->toBeFalse();
});
