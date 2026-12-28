<?php

use App\Models\OrganizationUnit;
use App\Models\User;
use Laravel\Passport\Passport;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);

    $this->unit = OrganizationUnit::factory()->create();

    $this->admin = User::factory()->create(['organization_unit_id' => null]);
    $this->admin->assignRole(Role::findByName('administrator', 'api'));

    $this->manager = User::factory()->create(['organization_unit_id' => $this->unit->id]);
    $this->manager->assignRole(Role::findByName('manager', 'api'));

    $this->supervisor = User::factory()->create(['organization_unit_id' => $this->unit->id]);
    $this->supervisor->assignRole(Role::findByName('supervisor', 'api'));

    $this->regularUser = User::factory()->create(['organization_unit_id' => $this->unit->id]);
});

test('admin can view and list users', function () {
    Passport::actingAs($this->admin, [], 'api');

    $this->getJson('/api/users/users')
        ->assertStatus(200)
        ->assertJsonStructure(['*' => ['id', 'name', 'email', 'organization_unit_id']]);

    $this->getJson("/api/users/users/{$this->supervisor->id}")
        ->assertStatus(200)
        ->assertJsonPath('user.id', $this->supervisor->id);
});

test('non-admin users cannot access administrative user endpoints', function (int $userIndex) {
    $users = [
        $this->manager,
        $this->supervisor,
        $this->regularUser,
    ];
    $user = $users[$userIndex];

    Passport::actingAs($user, [], 'api');

    $this->getJson('/api/users/users')->assertStatus(403);
    $this->getJson("/api/users/users/{$user->id}")->assertStatus(403);
    $this->patchJson("/api/users/users/{$user->id}", ['name' => 'Hacked'])->assertStatus(403);
})->with([0, 1, 2]);

test('admin can create users with organization unit rules', function () {
    Passport::actingAs($this->admin, [], 'api');

    $this->postJson('/api/users/users', [
        'name' => 'New Supervisor',
        'email' => 'new-supervisor@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'supervisor',
        'organization_unit_id' => $this->unit->id,
    ])->assertStatus(201);

    $this->postJson('/api/users/users', [
        'name' => 'New Admin',
        'email' => 'new-admin@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'administrator',
    ])->assertStatus(201);

    $this->postJson('/api/users/users', [
        'name' => 'No Unit Supervisor',
        'email' => 'no-unit@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'supervisor',
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['organization_unit_id']);
});

test('admin can update all fields of a user', function () {
    Passport::actingAs($this->admin, [], 'api');

    $target = User::factory()->create([
        'organization_unit_id' => $this->unit->id,
        'name' => 'Old Name',
    ]);
    $target->assignRole('supervisor');

    $newUnit = OrganizationUnit::factory()->create();

    $this->putJson("/api/users/users/{$target->id}", [
        'name' => 'New Name',
        'email' => 'updated@example.com',
        'force_password_change' => true,
        'role' => 'manager',
        'organization_unit_id' => $newUnit->id,
    ])->assertStatus(200);

    $target->refresh();
    expect($target->name)->toBe('New Name');
    expect($target->email)->toBe('updated@example.com');
    expect($target->force_password_change)->toBeTrue();
    expect($target->organization_unit_id)->toBe($newUnit->id);
    expect($target->hasRole('manager', 'api'))->toBeTrue();
});

test('admin can soft delete restore and force delete users', function () {
    Passport::actingAs($this->admin, [], 'api');

    $user = User::factory()->create();

    $this->deleteJson("/api/users/users/{$user->id}")->assertStatus(200);
    expect(User::withTrashed()->find($user->id)->trashed())->toBeTrue();

    $this->postJson("/api/users/users/{$user->id}/restore")->assertStatus(200);
    expect($user->fresh()->trashed())->toBeFalse();

    $user->delete();
    $this->deleteJson("/api/users/users/{$user->id}/force")->assertStatus(200);
    expect(User::withTrashed()->find($user->id))->toBeNull();
});

test('admin cannot delete or force delete themselves', function () {
    Passport::actingAs($this->admin, [], 'api');

    $this->deleteJson("/api/users/users/{$this->admin->id}")->assertStatus(403);

    $this->admin->delete();
    $this->deleteJson("/api/users/users/{$this->admin->id}/force")->assertStatus(403);

    $this->admin->restore();
});

test('non-admin cannot manage roles or permissions', function () {
    Passport::actingAs($this->manager, [], 'api');

    $target = User::factory()->create();

    $this->postJson("/api/users/manage/{$target->id}/assign-role", ['role' => 'manager'])
        ->assertStatus(403);
    $this->postJson("/api/users/manage/{$target->id}/sync-roles", ['roles' => ['supervisor']])
        ->assertStatus(403);
});

test('admin can assign remove sync roles and give permissions', function () {
    Passport::actingAs($this->admin, [], 'api');

    $target = User::factory()->create(['organization_unit_id' => $this->unit->id]);

    $this->postJson("/api/users/manage/{$target->id}/assign-role", ['role' => 'manager'])
        ->assertStatus(200);
    expect($target->fresh()->hasRole('manager', 'api'))->toBeTrue();

    $this->postJson("/api/users/manage/{$target->id}/remove-role", ['role' => 'manager'])
        ->assertStatus(200);
    expect($target->fresh()->hasRole('manager', 'api'))->toBeFalse();

    $this->postJson("/api/users/manage/{$target->id}/sync-roles", ['roles' => ['supervisor']])
        ->assertStatus(200);
    expect($target->fresh()->hasRole('supervisor', 'api'))->toBeTrue();

    $this->postJson("/api/users/manage/{$target->id}/give-permission", ['permission' => 'view-users'])
        ->assertStatus(200);
    expect($target->fresh()->hasPermissionTo('view-users', 'api'))->toBeTrue();
});
