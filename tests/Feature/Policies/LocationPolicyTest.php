<?php

use App\Models\Location;
use App\Models\OrganizationUnit;
use App\Models\User;
use App\Policies\LocationPolicy;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);

    $this->policy = new LocationPolicy;

    $this->unitA = OrganizationUnit::factory()->create();
    $this->unitB = OrganizationUnit::factory()->create();

    $this->adminUser = User::factory()->create(['organization_unit_id' => null]);
    $this->adminUser->assignRole(Role::findByName('administrator', 'api'));

    $this->managerA = User::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $this->managerA->assignRole(Role::findByName('manager', 'api'));

    $this->supervisorA = User::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $this->supervisorA->assignRole(Role::findByName('supervisor', 'api'));

    $this->userWithoutRole = User::factory()->create(['organization_unit_id' => $this->unitA->id]);

    $this->locationA = Location::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $this->locationB = Location::factory()->create(['organization_unit_id' => $this->unitB->id]);
});

test('viewAny follows permissions and role matrix', function () {
    expect($this->policy->viewAny($this->adminUser))->toBeTrue();
    expect($this->policy->viewAny($this->managerA))->toBeTrue();
    expect($this->policy->viewAny($this->supervisorA))->toBeTrue();
    expect($this->policy->viewAny($this->userWithoutRole))->toBeFalse();
});

test('view allows same unit and admin but denies cross-unit', function () {
    expect($this->policy->view($this->adminUser, $this->locationB))->toBeTrue();
    expect($this->policy->view($this->managerA, $this->locationA))->toBeTrue();
    expect($this->policy->view($this->supervisorA, $this->locationA))->toBeTrue();
    expect($this->policy->view($this->managerA, $this->locationB))->toBeFalse();
    expect($this->policy->view($this->supervisorA, $this->locationB))->toBeFalse();
    expect($this->policy->view($this->userWithoutRole, $this->locationA))->toBeFalse();
});

test('view denies user without organization unit', function () {
    $managerWithoutUnit = User::factory()->create(['organization_unit_id' => null]);
    $managerWithoutUnit->assignRole(Role::findByName('manager', 'api'));

    expect($this->policy->view($managerWithoutUnit, $this->locationA))->toBeFalse();
});

test('create allows admin and manager but denies supervisor', function () {
    expect($this->policy->create($this->adminUser))->toBeTrue();
    expect($this->policy->create($this->managerA))->toBeTrue();
    expect($this->policy->create($this->supervisorA))->toBeFalse();
    expect($this->policy->create($this->userWithoutRole))->toBeFalse();
});

test('update and delete are scoped to manager own unit', function () {
    expect($this->policy->update($this->managerA, $this->locationA))->toBeTrue();
    expect($this->policy->delete($this->managerA, $this->locationA))->toBeTrue();

    expect($this->policy->update($this->managerA, $this->locationB))->toBeFalse();
    expect($this->policy->delete($this->managerA, $this->locationB))->toBeFalse();

    expect($this->policy->update($this->supervisorA, $this->locationA))->toBeFalse();
    expect($this->policy->delete($this->supervisorA, $this->locationA))->toBeFalse();
});

test('restore and forceDelete are administrator only', function () {
    expect($this->policy->restore($this->adminUser, $this->locationA))->toBeTrue();
    expect($this->policy->forceDelete($this->adminUser, $this->locationB))->toBeTrue();

    expect($this->policy->restore($this->managerA, $this->locationA))->toBeFalse();
    expect($this->policy->forceDelete($this->managerA, $this->locationA))->toBeFalse();
    expect($this->policy->restore($this->supervisorA, $this->locationA))->toBeFalse();
    expect($this->policy->forceDelete($this->supervisorA, $this->locationA))->toBeFalse();
});

test('admin can access any location', function () {
    expect($this->policy->view($this->adminUser, $this->locationB))->toBeTrue();
    expect($this->policy->update($this->adminUser, $this->locationB))->toBeTrue();
    expect($this->policy->delete($this->adminUser, $this->locationB))->toBeTrue();
    expect($this->policy->restore($this->adminUser, $this->locationB))->toBeTrue();
    expect($this->policy->forceDelete($this->adminUser, $this->locationB))->toBeTrue();
});
