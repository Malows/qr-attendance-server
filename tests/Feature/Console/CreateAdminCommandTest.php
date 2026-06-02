<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    // Create roles and permissions
    $adminRole = Role::create(['name' => 'administrator', 'guard_name' => 'api']);
    $managerRole = Role::create(['name' => 'manager', 'guard_name' => 'api']);
    $supervisorRole = Role::create(['name' => 'supervisor', 'guard_name' => 'api']);

    // Create some basic permissions
    $permissions = [
        'view-users', 'create-users', 'edit-users', 'delete-users',
        'view-locations', 'create-locations', 'edit-locations', 'delete-locations',
    ];

    foreach ($permissions as $permission) {
        Permission::create(['name' => $permission, 'guard_name' => 'api']);
    }

    // Assign all permissions to administrator
    $adminRole->givePermissionTo(Permission::all());
});

test('command creates admin when no administrators exist', function () {
    // Arrange: Ensure no administrators exist
    expect(User::role('administrator', 'api')->count())->toBe(0);

    // Act: Run the command with options
    $this->artisan('admin:create', [
        '--email' => 'admin@test.com',
        '--name' => 'Test Admin',
        '--password' => 'password123',
    ])->assertExitCode(0);

    // Assert: Admin user was created
    $admin = User::where('email', 'admin@test.com')->first();
    expect($admin)->not->toBeNull();
    expect($admin->name)->toBe('Test Admin');
    expect($admin->hasRole('administrator', 'api'))->toBeTrue();
    expect(Hash::check('password123', $admin->password))->toBeTrue();
    expect($admin->force_password_change)->toBeFalse();
});

test('command does nothing when administrator already exists', function () {
    // Arrange: Create an existing administrator
    $existingAdmin = User::factory()->create([
        'email' => 'existing@admin.com',
    ]);
    $adminRole = Role::where('name', 'administrator')->where('guard_name', 'api')->first();
    $existingAdmin->assignRole($adminRole);

    // Act: Try to run the command
    $this->artisan('admin:create', [
        '--email' => 'new@admin.com',
        '--name' => 'New Admin',
        '--password' => 'password123',
    ])->assertExitCode(0);

    // Assert: No new admin was created
    expect(User::where('email', 'new@admin.com')->exists())->toBeFalse();
    expect(User::role('administrator', 'api')->count())->toBe(1);
});

test('command fails when administrator role does not exist', function () {
    // Arrange: Remove the administrator role
    Role::where('name', 'administrator')->delete();

    // Act & Assert: Command should fail
    $this->artisan('admin:create', [
        '--email' => 'admin@test.com',
        '--name' => 'Test Admin',
        '--password' => 'password123',
    ])->assertExitCode(1);

    // Assert: No user was created
    expect(User::where('email', 'admin@test.com')->exists())->toBeFalse();
});

test('command fails when email already exists', function () {
    // Arrange: Create a user with the target email (but not admin)
    User::factory()->create([
        'email' => 'existing@user.com',
    ]);

    // Act & Assert: Command should fail
    $this->artisan('admin:create', [
        '--email' => 'existing@user.com',
        '--name' => 'Test Admin',
        '--password' => 'password123',
    ])->assertExitCode(1);

    // Assert: User is not an administrator
    $user = User::where('email', 'existing@user.com')->first();
    expect($user->hasRole('administrator', 'api'))->toBeFalse();
});

test('command works interactively without options', function () {
    // Act: Run command and provide input interactively
    $this->artisan('admin:create')
        ->expectsQuestion('Email del administrador', 'interactive@admin.com')
        ->expectsQuestion('Nombre del administrador', 'Interactive Admin')
        ->expectsQuestion('Contraseña del administrador (mínimo 8 caracteres)', 'password123')
        ->expectsQuestion('Confirmar contraseña', 'password123')
        ->assertExitCode(0);

    // Assert: Admin was created
    $admin = User::where('email', 'interactive@admin.com')->first();
    expect($admin)->not->toBeNull();
    expect($admin->name)->toBe('Interactive Admin');
    expect($admin->hasRole('administrator', 'api'))->toBeTrue();
});

test('command fails with mismatched password confirmation', function () {
    // Act & Assert: Command should fail with mismatched passwords
    $this->artisan('admin:create')
        ->expectsQuestion('Email del administrador', 'test@admin.com')
        ->expectsQuestion('Nombre del administrador', 'Test Admin')
        ->expectsQuestion('Contraseña del administrador (mínimo 8 caracteres)', 'password123')
        ->expectsQuestion('Confirmar contraseña', 'differentpassword')
        ->assertExitCode(1);

    // Assert: No admin was created
    expect(User::where('email', 'test@admin.com')->exists())->toBeFalse();
});

test('command fails when password is too short', function () {
    $this->artisan('admin:create')
        ->expectsQuestion('Email del administrador', 'short@admin.com')
        ->expectsQuestion('Nombre del administrador', 'Short Admin')
        ->expectsQuestion('Contraseña del administrador (mínimo 8 caracteres)', 'short')
        ->assertExitCode(1);

    expect(User::where('email', 'short@admin.com')->exists())->toBeFalse();
});

test('command shows admin count when multiple exist', function () {
    // Arrange: Create multiple administrators
    $admin1 = User::factory()->create();
    $admin2 = User::factory()->create();
    $adminRole = Role::where('name', 'administrator')->where('guard_name', 'api')->first();
    $admin1->assignRole($adminRole);
    $admin2->assignRole($adminRole);

    // Act: Run the command
    $this->artisan('admin:create')
        ->expectsOutput('✅ Ya existe(n) 2 administrador(es) en el sistema.')
        ->assertExitCode(0);
});

test('command assigns all permissions to created admin', function () {
    // Act: Create admin
    $this->artisan('admin:create', [
        '--email' => 'admin@test.com',
        '--name' => 'Test Admin',
        '--password' => 'password123',
    ])->assertExitCode(0);

    // Assert: Admin has all permissions
    $admin = User::where('email', 'admin@test.com')->first();
    $allPermissions = Permission::where('guard_name', 'api')->get();

    foreach ($allPermissions as $permission) {
        expect($admin->hasPermissionTo($permission))->toBeTrue();
    }
});

test('command reports error when admin creation fails', function () {
    User::creating(function () {
        throw new \Exception('boom');
    });

    $this->artisan('admin:create', [
        '--email' => 'fail@admin.com',
        '--name' => 'Fail Admin',
        '--password' => 'password123',
    ])
        ->expectsOutput('❌ Error al crear el administrador: boom')
        ->assertExitCode(1);

    User::flushEventListeners();
});
