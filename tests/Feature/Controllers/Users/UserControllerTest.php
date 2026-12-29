<?php

use App\Models\OrganizationUnit;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    // Create permissions
    $permissions = [
        'view-users',
        'create-users',
        'edit-users',
        'delete-users',
        'view-roles',
        'assign-roles',
        'revoke-roles',
        'assign-permissions',
        'revoke-permissions',
    ];

    foreach ($permissions as $permission) {
        Permission::create(['name' => $permission, 'guard_name' => 'api']);
    }

    // Create roles
    $adminRole = Role::create(['name' => 'administrator', 'guard_name' => 'api']);
    $adminRole->givePermissionTo(Permission::all());

    Role::create(['name' => 'manager', 'guard_name' => 'api']);
    Role::create(['name' => 'supervisor', 'guard_name' => 'api']);

    // Create admin user
    $this->admin = User::factory()->create(['organization_unit_id' => null]);
    $this->admin->assignRole($adminRole);
    $this->organizationUnit = OrganizationUnit::factory()->create();
});

test('admin can list all users', function () {
    // Create additional users
    User::factory()->count(3)->create();

    $response = $this->actingAs($this->admin, 'api')
        ->getJson('/api/users/users');

    $response->assertStatus(200)
        ->assertJsonStructure([
            '*' => ['id', 'name', 'email', 'created_at'],
        ]);
});

test('admin can search users by name or email', function () {
    User::factory()->create(['name' => 'John Doe', 'email' => 'john@example.com']);
    User::factory()->create(['name' => 'Jane Smith', 'email' => 'jane@example.com']);

    $response = $this->actingAs($this->admin, 'api')
        ->getJson('/api/users/users?search=john');

    $response->assertStatus(200);
    expect($response->json())->toHaveCount(1);
    expect($response->json('0.name'))->toBe('John Doe');
});

test('admin can filter users by role', function () {
    $managerRole = Role::findByName('manager', 'api');
    $manager = User::factory()->create();
    $manager->assignRole($managerRole);

    $supervisorRole = Role::findByName('supervisor', 'api');
    $supervisor = User::factory()->create();
    $supervisor->assignRole($supervisorRole);

    $response = $this->actingAs($this->admin, 'api')
        ->getJson('/api/users/users?role=manager');

    $response->assertStatus(200);
    $data = $response->json();
    expect(count($data))->toBeGreaterThanOrEqual(1);
});

test('admin can create a new user', function () {
    $response = $this->actingAs($this->admin, 'api')
        ->postJson('/api/users/users', [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'supervisor',
            'organization_unit_id' => $this->organizationUnit->id,
        ]);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'user' => ['id', 'name', 'email', 'roles'],
            'message',
        ]);

    $user = User::where('email', 'newuser@example.com')->first();
    expect($user)->not->toBeNull();
    expect($user->hasRole('supervisor'))->toBeTrue();
    expect($user->organization_unit_id)->toBe($this->organizationUnit->id);
    expect(Hash::check('password123', $user->password))->toBeTrue();
});

test('user creation requires valid email', function () {
    $response = $this->actingAs($this->admin, 'api')
        ->postJson('/api/users/users', [
            'name' => 'Test User',
            'email' => 'invalid-email',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

test('user creation requires unique email', function () {
    $existingUser = User::factory()->create(['email' => 'existing@example.com']);

    $response = $this->actingAs($this->admin, 'api')
        ->postJson('/api/users/users', [
            'name' => 'New User',
            'email' => 'existing@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['email']);
});

test('user creation requires password confirmation', function () {
    $response = $this->actingAs($this->admin, 'api')
        ->postJson('/api/users/users', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'different123',
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['password']);
});

test('admin can view a specific user', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($this->admin, 'api')
        ->getJson("/api/users/users/{$user->id}");

    $response->assertStatus(200)
        ->assertJsonStructure([
            'user' => ['id', 'name', 'email', 'roles', 'permissions'],
        ]);
});

test('admin can update a user', function () {
    $user = User::factory()->create(['name' => 'Old Name']);

    $response = $this->actingAs($this->admin, 'api')
        ->putJson("/api/users/users/{$user->id}", [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
        ]);

    $response->assertStatus(200)
        ->assertJson([
            'user' => [
                'name' => 'Updated Name',
                'email' => 'updated@example.com',
            ],
        ]);

    $user->refresh();
    expect($user->name)->toBe('Updated Name');
    expect($user->email)->toBe('updated@example.com');
});

test('admin can update user password', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($this->admin, 'api')
        ->putJson("/api/users/users/{$user->id}", [
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

    $response->assertStatus(200);

    $user->refresh();
    expect(Hash::check('newpassword123', $user->password))->toBeTrue();
});

test('admin can soft delete a user', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($this->admin, 'api')
        ->deleteJson("/api/users/users/{$user->id}");

    $response->assertStatus(200);

    expect(User::find($user->id))->toBeNull();
    expect(User::withTrashed()->find($user->id))->not->toBeNull();
});

test('admin can restore a soft deleted user', function () {
    $user = User::factory()->create();
    $user->delete();

    $response = $this->actingAs($this->admin, 'api')
        ->postJson("/api/users/users/{$user->id}/restore");

    $response->assertStatus(200);

    expect(User::find($user->id))->not->toBeNull();
});

test('admin can permanently delete a user', function () {
    $user = User::factory()->create();
    $user->delete();

    $response = $this->actingAs($this->admin, 'api')
        ->deleteJson("/api/users/users/{$user->id}/force");

    $response->assertStatus(200);

    expect(User::withTrashed()->find($user->id))->toBeNull();
});

test('users endpoint requires authentication', function () {
    $response = $this->getJson('/api/users/users');
    $response->assertStatus(401);
});

test('users can be sorted by different fields', function () {
    $user1 = User::factory()->create(['name' => 'Albert', 'created_at' => now()->subDays(2)]);
    $user2 = User::factory()->create(['name' => 'Zara', 'created_at' => now()->subDay()]);

    $response = $this->actingAs($this->admin, 'api')
        ->getJson('/api/users/users?sort_by=name&sort_order=asc');

    $response->assertStatus(200);
    $data = $response->json();
    expect($data[0]['name'])->toBe('Albert');
});

test('force password change flag can be set on user creation', function () {
    $response = $this->actingAs($this->admin, 'api')
        ->postJson('/api/users/users', [
            'name' => 'Force Change User',
            'email' => 'forcechange@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'organization_unit_id' => $this->organizationUnit->id,
            'force_password_change' => true,
        ]);

    $response->assertStatus(201);

    $user = User::where('email', 'forcechange@example.com')->first();
    expect($user->force_password_change)->toBeTrue();
});
