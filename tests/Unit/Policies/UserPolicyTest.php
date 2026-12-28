<?php

use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, DatabaseMigrations::class);

beforeEach(function () {
    $this->policy = new UserPolicy;

    $this->viewPermission = Permission::create(['name' => 'view-users', 'guard_name' => 'api']);
    $this->createPermission = Permission::create(['name' => 'create-users', 'guard_name' => 'api']);
    $this->editPermission = Permission::create(['name' => 'edit-users', 'guard_name' => 'api']);
    $this->deletePermission = Permission::create(['name' => 'delete-users', 'guard_name' => 'api']);

    $this->adminRole = Role::create(['name' => 'administrator', 'guard_name' => 'api']);
});

it('allows viewAny only with permission', function () {
    $user = User::factory()->create();

    expect($this->policy->viewAny($user))->toBeFalse();

    $user->givePermissionTo($this->viewPermission);

    expect($this->policy->viewAny($user))->toBeTrue();
});

it('allows view for self or with permission', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    expect($this->policy->view($user, $user))->toBeTrue();
    expect($this->policy->view($user, $other))->toBeFalse();

    $user->givePermissionTo($this->viewPermission);

    expect($this->policy->view($user, $other))->toBeTrue();
});

it('allows create and update based on permissions or self', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    expect($this->policy->create($user))->toBeFalse();
    $user->givePermissionTo($this->createPermission);
    expect($this->policy->create($user))->toBeTrue();

    expect($this->policy->update($user, $user))->toBeTrue();
    expect($this->policy->update($user, $other))->toBeFalse();

    $user->givePermissionTo($this->editPermission);
    expect($this->policy->update($user, $other))->toBeTrue();
});

it('enforces delete and force delete rules', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $user->givePermissionTo($this->deletePermission);

    expect($this->policy->delete($user, $user))->toBeFalse();
    expect($this->policy->forceDelete($user, $user))->toBeFalse();

    expect($this->policy->delete($user, $other))->toBeTrue();
    expect($this->policy->forceDelete($user, $other))->toBeTrue();

    $otherUser = User::factory()->create();
    expect($this->policy->delete($otherUser, $user))->toBeFalse();
    expect($this->policy->forceDelete($otherUser, $user))->toBeFalse();
});

it('allows restore only with delete permission', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    expect($this->policy->restore($user, $other))->toBeFalse();

    $user->givePermissionTo($this->deletePermission);

    expect($this->policy->restore($user, $other))->toBeTrue();
});

it('allows role and permission management only for administrators', function () {
    $admin = User::factory()->create();
    $admin->assignRole($this->adminRole);
    $other = User::factory()->create();

    expect($this->policy->assignRole($admin, $other))->toBeTrue();
    expect($this->policy->removeRole($admin, $other))->toBeTrue();
    expect($this->policy->syncRoles($admin, $other))->toBeTrue();
    expect($this->policy->givePermission($admin, $other))->toBeTrue();
    expect($this->policy->revokePermission($admin, $other))->toBeTrue();

    $nonAdmin = User::factory()->create();

    expect($this->policy->assignRole($nonAdmin, $other))->toBeFalse();
    expect($this->policy->removeRole($nonAdmin, $other))->toBeFalse();
    expect($this->policy->syncRoles($nonAdmin, $other))->toBeFalse();
    expect($this->policy->givePermission($nonAdmin, $other))->toBeFalse();
    expect($this->policy->revokePermission($nonAdmin, $other))->toBeFalse();
});
