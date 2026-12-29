<?php

use App\Models\User;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, DatabaseMigrations::class);

beforeEach(function () {
    $this->policy = new UserPolicy;
    $this->adminRole = Role::create(['name' => 'administrator', 'guard_name' => 'api']);
});

it('allows user administration only for administrators', function () {
    $admin = User::factory()->create();
    $admin->assignRole($this->adminRole);
    $other = User::factory()->create();
    $regular = User::factory()->create();

    expect($this->policy->viewAny($admin))->toBeTrue();
    expect($this->policy->view($admin, $other))->toBeTrue();
    expect($this->policy->create($admin))->toBeTrue();
    expect($this->policy->update($admin, $other))->toBeTrue();
    expect($this->policy->delete($admin, $other))->toBeTrue();
    expect($this->policy->restore($admin, $other))->toBeTrue();
    expect($this->policy->forceDelete($admin, $other))->toBeTrue();

    expect($this->policy->viewAny($regular))->toBeFalse();
    expect($this->policy->view($regular, $regular))->toBeFalse();
    expect($this->policy->create($regular))->toBeFalse();
    expect($this->policy->update($regular, $regular))->toBeFalse();
    expect($this->policy->delete($regular, $other))->toBeFalse();
    expect($this->policy->restore($regular, $other))->toBeFalse();
    expect($this->policy->forceDelete($regular, $other))->toBeFalse();
});

it('prevents administrators from deleting themselves', function () {
    $admin = User::factory()->create();
    $admin->assignRole($this->adminRole);

    expect($this->policy->delete($admin, $admin))->toBeFalse();
    expect($this->policy->forceDelete($admin, $admin))->toBeFalse();
});

it('allows role and permission management only for administrators', function () {
    $admin = User::factory()->create();
    $admin->assignRole($this->adminRole);
    $other = User::factory()->create();
    $nonAdmin = User::factory()->create();

    expect($this->policy->assignRole($admin, $other))->toBeTrue();
    expect($this->policy->removeRole($admin, $other))->toBeTrue();
    expect($this->policy->syncRoles($admin, $other))->toBeTrue();
    expect($this->policy->givePermission($admin, $other))->toBeTrue();
    expect($this->policy->revokePermission($admin, $other))->toBeTrue();

    expect($this->policy->assignRole($nonAdmin, $other))->toBeFalse();
    expect($this->policy->removeRole($nonAdmin, $other))->toBeFalse();
    expect($this->policy->syncRoles($nonAdmin, $other))->toBeFalse();
    expect($this->policy->givePermission($nonAdmin, $other))->toBeFalse();
    expect($this->policy->revokePermission($nonAdmin, $other))->toBeFalse();
});
