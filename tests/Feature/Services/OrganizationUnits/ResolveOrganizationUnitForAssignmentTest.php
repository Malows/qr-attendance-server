<?php

use App\Models\OrganizationUnit;
use App\Models\User;
use App\Services\OrganizationUnits\ResolveOrganizationUnitForAssignment;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);

    $this->resolver = app(ResolveOrganizationUnitForAssignment::class);
    $this->unitA = OrganizationUnit::factory()->create();
    $this->unitB = OrganizationUnit::factory()->create();
});

test('non administrator inherits own organization unit', function () {
    $manager = User::factory()->create(['organization_unit_id' => $this->unitA->id]);
    $manager->assignRole(Role::findByName('manager', 'api'));

    expect($this->resolver->execute($manager))->toBe($this->unitA->id);
    expect($this->resolver->execute($manager, $this->unitB->id))->toBe($this->unitA->id);
});

test('non administrator without organization unit is rejected', function () {
    $manager = User::factory()->create(['organization_unit_id' => null]);
    $manager->assignRole(Role::findByName('manager', 'api'));

    expect(fn () => $this->resolver->execute($manager))
        ->toThrow(ValidationException::class);
});

test('administrator must provide organization unit', function () {
    $admin = User::factory()->create(['organization_unit_id' => null]);
    $admin->assignRole(Role::findByName('administrator', 'api'));

    expect($this->resolver->execute($admin, $this->unitB->id))->toBe($this->unitB->id);

    expect(fn () => $this->resolver->execute($admin))
        ->toThrow(ValidationException::class);
    expect(fn () => $this->resolver->execute($admin, ''))
        ->toThrow(ValidationException::class);
});
