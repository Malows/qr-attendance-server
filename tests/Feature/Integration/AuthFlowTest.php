<?php

use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\Passport;

beforeEach(function () {
    $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);

    $this->artisan('passport:client', [
        '--personal' => true,
        '--name' => 'Integration Personal Access Client',
        '--provider' => 'users',
        '--no-interaction' => true,
    ]);

    $this->artisan('passport:client', [
        '--personal' => true,
        '--name' => 'Integration Employee Client',
        '--provider' => 'employees',
        '--no-interaction' => true,
    ]);
});

test('user auth flow: register, login, refresh, logout', function () {
    $register = $this->postJson('/api/users/auth/register', [
        'name' => 'Flow User',
        'email' => 'flow@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $register->assertStatus(201)
        ->assertJsonStructure([
            'user' => ['id', 'name', 'email'],
            'access_token',
            'refresh_token',
            'token_type',
        ]);

    $login = $this->postJson('/api/users/auth/login', [
        'username' => 'flow@example.com',
        'password' => 'password123',
    ]);

    $login->assertStatus(200)
        ->assertJsonStructure([
            'user' => ['id', 'email'],
            'access_token',
            'refresh_token',
            'token_type',
        ]);

    $user = User::where('email', 'flow@example.com')->firstOrFail();

    Passport::actingAs($user, [], 'api');

    $refresh = $this->postJson('/api/users/auth/refresh', [
        'refresh_token' => 'dummy-refresh-token',
    ]);

    $refresh->assertStatus(200)
        ->assertJsonStructure([
            'access_token',
            'refresh_token',
            'token_type',
            'message',
        ]);

    $logout = $this->postJson('/api/users/auth/logout');
    $logout->assertStatus(200);
});

test('employee auth flow: login, refresh, logout', function () {
    $owner = User::factory()->create();

    $employee = Employee::factory()->create([
        'user_id' => $owner->id,
        'email' => 'employee-flow@example.com',
        'password' => Hash::make('password123'),
    ]);

    $login = $this->postJson('/api/employees/auth/login', [
        'username' => 'employee-flow@example.com',
        'password' => 'password123',
    ]);

    $login->assertStatus(200)
        ->assertJsonStructure([
            'employee' => ['id', 'email'],
            'access_token',
            'refresh_token',
            'token_type',
        ]);

    Passport::actingAs($employee, [], 'employee');

    $refresh = $this->postJson('/api/employees/auth/refresh', [
        'refresh_token' => 'dummy-refresh-token',
    ]);

    $refresh->assertStatus(200)
        ->assertJsonStructure([
            'access_token',
            'refresh_token',
            'token_type',
            'message',
        ]);

    $logout = $this->postJson('/api/employees/auth/logout');
    $logout->assertStatus(200);
});
