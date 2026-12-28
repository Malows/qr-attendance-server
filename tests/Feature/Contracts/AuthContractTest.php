<?php

use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\Passport;

beforeEach(function () {
    $this->artisan('passport:client', [
        '--personal' => true,
        '--name' => 'Users Contract Client',
        '--provider' => 'users',
        '--no-interaction' => true,
    ]);

    $this->artisan('passport:client', [
        '--personal' => true,
        '--name' => 'Employees Contract Client',
        '--provider' => 'employees',
        '--no-interaction' => true,
    ]);

    $this->userKeys = [
        'id',
        'name',
        'email',
        'force_password_change',
        'email_verified_at',
        'two_factor_confirmed_at',
        'created_at',
        'updated_at',
        'deleted_at',
        'organization_unit_id',
        'roles',
    ];

    $this->employeeKeys = [
        'id',
        'user_id',
        'organization_unit_id',
        'first_name',
        'last_name',
        'email',
        'force_password_change',
        'phone',
        'employee_code',
        'hire_date',
        'position',
        'notes',
        'is_active',
        'created_at',
        'updated_at',
        'deleted_at',
    ];
});

test('users login response keeps its JSON contract', function () {
    $user = User::factory()->create([
        'email' => 'contract-user@example.com',
        'password' => Hash::make('password123'),
    ]);

    $response = $this->postJson('/api/users/auth/login', [
        'username' => 'contract-user@example.com',
        'password' => 'password123',
    ]);

    $response->assertOk();

    expect(array_keys($response->json()))->toEqualCanonicalizing([
        'user',
        'access_token',
        'refresh_token',
        'token_type',
        'expires_in',
        'force_password_change',
        'message',
    ]);
    expect(array_keys($response->json('user')))->toEqualCanonicalizing($this->userKeys);
    expect($response->json('user.id'))->toBe($user->id);
    expect($response->json('token_type'))->toBe('Bearer');
    expect($response->json('message'))->toBe(__('messages.login.success'));
});

test('users login validation error keeps its JSON contract', function () {
    $response = $this->postJson('/api/users/auth/login', [
        'username' => 'missing@example.com',
        'password' => 'password123',
    ]);

    $response->assertStatus(422);
    expect(array_keys($response->json()))->toEqualCanonicalizing(['message', 'errors']);
    expect(array_keys($response->json('errors')))->toBe(['username']);
});

test('users logout response keeps its JSON contract', function () {
    $user = User::factory()->create();

    Passport::actingAs($user, [], 'api');

    $response = $this->postJson('/api/users/auth/logout');

    $response->assertOk();
    expect($response->json())->toBe([
        'message' => __('messages.responses.user_logged_out'),
    ]);
});

test('users refresh response keeps its JSON contract', function () {
    $user = User::factory()->create();

    Passport::actingAs($user, [], 'api');

    $response = $this->postJson('/api/users/auth/refresh', [
        'refresh_token' => 'dummy-refresh-token',
    ]);

    $response->assertOk();
    expect(array_keys($response->json()))->toEqualCanonicalizing([
        'access_token',
        'refresh_token',
        'token_type',
        'expires_in',
        'message',
    ]);
    expect($response->json('token_type'))->toBe('Bearer');
    expect($response->json('message'))->toBe(__('messages.responses.token_refreshed'));
});

test('users profile response keeps its JSON contract', function () {
    $user = User::factory()->create();

    Passport::actingAs($user, [], 'api');

    $response = $this->getJson('/api/users/auth/profile');

    $response->assertOk();
    expect(array_keys($response->json()))->toEqualCanonicalizing($this->userKeys);
    expect($response->json('id'))->toBe($user->id);
});

test('users update password response keeps its JSON contract', function () {
    $user = User::factory()->create([
        'password' => null,
        'force_password_change' => true,
    ]);

    Passport::actingAs($user, [], 'api');

    $response = $this->postJson('/api/users/auth/update-password', [
        'new_password' => 'newpassword123',
        'new_password_confirmation' => 'newpassword123',
    ]);

    $response->assertOk();
    expect($response->json())->toBe([
        'message' => __('messages.responses.password_updated'),
    ]);
});

test('employees login response keeps its JSON contract', function () {
    $owner = User::factory()->create();
    $employee = Employee::factory()->create([
        'user_id' => $owner->id,
        'email' => 'contract-employee@example.com',
        'password' => Hash::make('password123'),
        'is_active' => true,
    ]);

    $response = $this->postJson('/api/employees/auth/login', [
        'username' => 'contract-employee@example.com',
        'password' => 'password123',
    ]);

    $response->assertOk();
    expect(array_keys($response->json()))->toEqualCanonicalizing([
        'employee',
        'access_token',
        'refresh_token',
        'token_type',
        'expires_in',
        'force_password_change',
        'message',
    ]);
    expect(array_keys($response->json('employee')))->toEqualCanonicalizing($this->employeeKeys);
    expect($response->json('employee.id'))->toBe($employee->id);
    expect($response->json('token_type'))->toBe('Bearer');
});

test('employees login validation error keeps its JSON contract', function () {
    $response = $this->postJson('/api/employees/auth/login', [
        'username' => 'missing@example.com',
        'password' => 'password123',
    ]);

    $response->assertStatus(422);
    expect(array_keys($response->json()))->toEqualCanonicalizing(['message', 'errors']);
    expect(array_keys($response->json('errors')))->toBe(['username']);
});

test('employees logout response keeps its JSON contract', function () {
    $owner = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $owner->id]);

    Passport::actingAs($employee, [], 'employee');

    $response = $this->postJson('/api/employees/auth/logout');

    $response->assertOk();
    expect($response->json())->toBe([
        'message' => __('messages.logout.success'),
    ]);
});

test('employees refresh response keeps its JSON contract', function () {
    $owner = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $owner->id]);

    Passport::actingAs($employee, [], 'employee');

    $response = $this->postJson('/api/employees/auth/refresh', [
        'refresh_token' => 'dummy-refresh-token',
    ]);

    $response->assertOk();
    expect(array_keys($response->json()))->toEqualCanonicalizing([
        'employee',
        'access_token',
        'refresh_token',
        'token_type',
        'expires_in',
        'message',
    ]);
    expect(array_keys($response->json('employee')))->toEqualCanonicalizing($this->employeeKeys);
    expect($response->json('token_type'))->toBe('Bearer');
    expect($response->json('message'))->toBe(__('messages.responses.token_refreshed'));
});

test('employees me response keeps its JSON contract', function () {
    $owner = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $owner->id]);

    Passport::actingAs($employee, [], 'employee');

    $response = $this->getJson('/api/employees/auth/me');

    $response->assertOk();
    expect(array_keys($response->json()))->toBe(['data']);
    expect(array_keys($response->json('data')))->toEqualCanonicalizing($this->employeeKeys);
    expect($response->json('data.id'))->toBe($employee->id);
});

test('employees update password response keeps its JSON contract', function () {
    $owner = User::factory()->create();
    $employee = Employee::factory()->create([
        'user_id' => $owner->id,
        'password' => null,
        'force_password_change' => true,
    ]);

    Passport::actingAs($employee, [], 'employee');

    $response = $this->postJson('/api/employees/auth/update-password', [
        'new_password' => 'newpassword123',
        'new_password_confirmation' => 'newpassword123',
    ]);

    $response->assertOk();
    expect($response->json())->toBe([
        'message' => __('messages.responses.password_updated'),
    ]);
});
