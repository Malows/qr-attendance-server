<?php

use Database\Seeders\RolePermissionSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => RolePermissionSeeder::class]);
});

test('seeder creates the three roles with the expected permission matrix', function () {
    $administrator = Role::findByName('administrator', 'api');
    $manager = Role::findByName('manager', 'api');
    $supervisor = Role::findByName('supervisor', 'api');

    expect($administrator->permissions)->toHaveCount(Permission::where('guard_name', 'api')->count());

    expect($manager->hasPermissionTo('view-users', 'api'))->toBeFalse();
    expect($manager->hasPermissionTo('view-organization-units', 'api'))->toBeFalse();
    expect($manager->hasPermissionTo('delete-attendances', 'api'))->toBeTrue();
    expect($manager->hasPermissionTo('create-locations', 'api'))->toBeTrue();
    expect($manager->hasPermissionTo('create-employees', 'api'))->toBeTrue();

    expect($supervisor->hasPermissionTo('view-locations', 'api'))->toBeTrue();
    expect($supervisor->hasPermissionTo('view-employees', 'api'))->toBeTrue();
    expect($supervisor->hasPermissionTo('view-attendances', 'api'))->toBeTrue();
    expect($supervisor->hasPermissionTo('create-attendances', 'api'))->toBeTrue();
    expect($supervisor->hasPermissionTo('edit-attendances', 'api'))->toBeTrue();
    expect($supervisor->hasPermissionTo('check-in-attendance', 'api'))->toBeTrue();
    expect($supervisor->hasPermissionTo('check-out-attendance', 'api'))->toBeTrue();
    expect($supervisor->hasPermissionTo('delete-attendances', 'api'))->toBeFalse();
    expect($supervisor->hasPermissionTo('view-reports', 'api'))->toBeFalse();
    expect($supervisor->hasPermissionTo('view-users', 'api'))->toBeFalse();
    expect($supervisor->hasPermissionTo('view-organization-units', 'api'))->toBeFalse();
});

test('reseed synchronizes stale permissions', function () {
    $supervisor = Role::findByName('supervisor', 'api');
    $supervisor->givePermissionTo('delete-attendances');

    expect($supervisor->hasPermissionTo('delete-attendances', 'api'))->toBeTrue();

    $this->artisan('db:seed', ['--class' => RolePermissionSeeder::class]);

    $supervisor->refresh();
    expect($supervisor->hasPermissionTo('delete-attendances', 'api'))->toBeFalse();
    expect($supervisor->hasPermissionTo('create-attendances', 'api'))->toBeTrue();

    $administrator = Role::findByName('administrator', 'api');
    expect($administrator->hasPermissionTo('delete-attendances', 'api'))->toBeTrue();
});
