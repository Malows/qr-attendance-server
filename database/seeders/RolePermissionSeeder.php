<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            // Organization unit permissions
            'view-organization-units',
            'create-organization-units',
            'edit-organization-units',
            'delete-organization-units',

            // Location permissions
            'view-locations',
            'create-locations',
            'edit-locations',
            'delete-locations',

            // Employee permissions
            'view-employees',
            'create-employees',
            'edit-employees',
            'delete-employees',

            // Attendance permissions
            'view-attendances',
            'create-attendances',
            'edit-attendances',
            'delete-attendances',
            'check-in-attendance',
            'check-out-attendance',

            // User management permissions
            'view-users',
            'create-users',
            'edit-users',
            'delete-users',

            // Role & Permission management
            'view-roles',
            'assign-roles',
            'revoke-roles',
            'assign-permissions',
            'revoke-permissions',

            // Reports permissions
            'view-reports',
            'export-reports',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'api',
            ]);
        }

        $allPermissions = Permission::where('guard_name', 'api')->pluck('name')->all();

        $administrator = Role::firstOrCreate([
            'name' => 'administrator',
            'guard_name' => 'api',
        ]);
        $administrator->syncPermissions($allPermissions);

        $manager = Role::firstOrCreate([
            'name' => 'manager',
            'guard_name' => 'api',
        ]);
        $manager->syncPermissions([
            'view-locations',
            'create-locations',
            'edit-locations',
            'delete-locations',
            'view-employees',
            'create-employees',
            'edit-employees',
            'delete-employees',
            'view-attendances',
            'create-attendances',
            'edit-attendances',
            'delete-attendances',
            'check-in-attendance',
            'check-out-attendance',
            'view-reports',
            'export-reports',
        ]);

        $supervisor = Role::firstOrCreate([
            'name' => 'supervisor',
            'guard_name' => 'api',
        ]);
        $supervisor->syncPermissions([
            'view-locations',
            'view-employees',
            'view-attendances',
            'create-attendances',
            'edit-attendances',
            'check-in-attendance',
            'check-out-attendance',
        ]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
