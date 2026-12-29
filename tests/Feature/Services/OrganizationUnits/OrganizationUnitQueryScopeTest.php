<?php

use App\Domain\OrganizationUnits\OrganizationUnitQueryScope;
use App\Models\Employee;
use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
    $this->scope = app(OrganizationUnitQueryScope::class);
    $this->admin = User::factory()->create(['organization_unit_id' => null]);
    $this->admin->assignRole(Role::findByName('administrator', 'api'));
    $this->manager = User::factory()->create();
    $this->manager->assignRole(Role::findByName('manager', 'api'));
    $this->employee = Employee::factory()->create();
});

test('trashed filter ignores unknown values', function () {
    $query = Employee::query();

    $result = $this->scope->applyTrashedFilter($query, $this->admin, 'invalid');

    expect($result)->toBe($query);
});

test('trashed filter ignores non administrator even with valid value', function () {
    $query = Employee::query();

    $result = $this->scope->applyTrashedFilter($query, $this->manager, 'only');

    expect($result)->toBe($query);
});

test('visibility returns empty query for user without management role', function () {
    $regular = User::factory()->create();
    $query = Employee::query();

    $this->scope->applyVisibility($query, $regular);

    expect($query->get())->toHaveCount(0);
});
