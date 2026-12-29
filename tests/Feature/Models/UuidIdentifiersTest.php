<?php

use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Location;
use App\Models\OrganizationUnit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Passport\Passport;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
    Storage::fake('public');
});

function expectUuidV7(?string $value): void
{
    expect($value)->toBeString();
    expect(Str::isUuid($value))->toBeTrue();
    expect($value[14])->toBe('7');
}

test('domain models use uuid v7 primary keys', function () {
    $organizationUnit = OrganizationUnit::factory()->create();
    $user = User::factory()->create(['organization_unit_id' => $organizationUnit->id]);
    $location = Location::factory()->create([
        'user_id' => $user->id,
        'organization_unit_id' => $organizationUnit->id,
    ]);
    $employee = Employee::factory()->create([
        'user_id' => $user->id,
        'organization_unit_id' => $organizationUnit->id,
    ]);
    $attendance = Attendance::factory()->create([
        'employee_id' => $employee->id,
        'location_id' => $location->id,
        'organization_unit_id' => $organizationUnit->id,
    ]);

    foreach ([$organizationUnit, $user, $location, $employee, $attendance] as $model) {
        expectUuidV7($model->id);
        expect($model->getKeyType())->toBe('string');
        expect($model->getIncrementing())->toBeFalse();
    }

    expect($user->organization_unit_id)->toBe($organizationUnit->id);
    expect($attendance->employee->id)->toBe($employee->id);
    expect($attendance->location->id)->toBe($location->id);
    expect($attendance->organizationUnit->id)->toBe($organizationUnit->id);
});

test('spatie models and activitylog use uuid v7 primary keys', function () {
    expectUuidV7(Role::findByName('administrator', 'api')->id);
    $permission = Permission::where('name', 'view-users')->firstOrFail();
    expectUuidV7($permission->id);

    $location = Location::factory()->create();
    $activity = Activity::query()
        ->where('subject_type', Location::class)
        ->where('subject_id', $location->id)
        ->firstOrFail();

    expectUuidV7($activity->id);
});

test('spatie pivots morphs and activity log store uuid references', function () {
    $user = User::factory()->create();
    $role = Role::findByName('manager', 'api');
    $permission = Permission::where('name', 'view-users')->firstOrFail();

    $user->assignRole($role);
    $user->givePermissionTo($permission);

    $this->assertDatabaseHas('model_has_roles', [
        'role_id' => $role->id,
        'model_type' => User::class,
        'model_id' => $user->id,
    ]);
    $this->assertDatabaseHas('model_has_permissions', [
        'permission_id' => $permission->id,
        'model_type' => User::class,
        'model_id' => $user->id,
    ]);

    $location = Location::factory()->create();
    $employee = Employee::factory()->create(['organization_unit_id' => $location->organization_unit_id]);
    $employee->locations()->attach($location->id);

    $this->assertDatabaseHas('employee_location', [
        'employee_id' => $employee->id,
        'location_id' => $location->id,
    ]);

    activity()->causedBy($user)->performedOn($location)->log('uuid.test');

    $activity = Activity::query()->where('description', 'uuid.test')->firstOrFail();

    expectUuidV7($activity->id);
    expect($activity->subject_id)->toBe($location->id);
    expect($activity->causer_id)->toBe($user->id);
    expect($activity->subject->id)->toBe($location->id);
    expect($activity->causer->id)->toBe($user->id);
});

test('passport oauth access token stores uuid user id', function () {
    $this->artisan('passport:client', [
        '--personal' => true,
        '--name' => 'UUID Test Client',
        '--provider' => 'users',
        '--no-interaction' => true,
    ]);

    $user = User::factory()->create([
        'email' => 'uuid-login@example.com',
        'password' => Hash::make('password123'),
    ]);

    $this->postJson('/api/users/auth/login', [
        'username' => 'uuid-login@example.com',
        'password' => 'password123',
    ])->assertStatus(200);

    $this->assertDatabaseHas('oauth_access_tokens', [
        'user_id' => $user->id,
    ]);
});

test('invalid uuid is rejected in payloads and routes', function () {
    $admin = User::factory()->create(['organization_unit_id' => null]);
    $admin->assignRole(Role::findByName('administrator', 'api'));

    Passport::actingAs($admin, [], 'api');

    $this->getJson('/api/users/locations?organization_unit_id=not-a-uuid')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['organization_unit_id']);

    $this->postJson('/api/users/attendances', [
        'employee_id' => 'not-a-uuid',
        'location_id' => 'not-a-uuid',
        'check_in' => now()->toDateTimeString(),
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['employee_id', 'location_id']);

    $this->getJson('/api/users/locations/not-a-uuid')->assertStatus(404);
});

test('api resources expose uuid string identifiers', function () {
    $admin = User::factory()->create(['organization_unit_id' => null]);
    $admin->assignRole(Role::findByName('administrator', 'api'));

    $location = Location::factory()->create(['user_id' => $admin->id]);

    Passport::actingAs($admin, [], 'api');

    $this->getJson("/api/users/locations/{$location->id}")
        ->assertStatus(200)
        ->assertJsonPath('id', $location->id)
        ->assertJsonPath('user_id', $admin->id)
        ->assertJsonPath('organization_unit_id', $location->organization_unit_id)
        ->assertJsonPath('qr_seed', $location->qr_seed)
        ->assertJsonMissingPath('uuid');
});
