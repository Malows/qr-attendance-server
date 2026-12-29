<?php

use App\Models\OrganizationUnit;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\Passport;

beforeEach(function () {
    $this->routes = [
        'login' => '/api/users/auth/login',
        'profile' => '/api/users/auth/profile',
        'logout' => '/api/users/auth/logout',
        'refresh' => '/api/users/auth/refresh',
        'register' => '/api/users/auth/register',
        'updatePassword' => '/api/users/auth/update-password',
    ];

    $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);

    // Create a personal access client for testing
    $this->artisan('passport:client', [
        '--personal' => true,
        '--name' => 'Test Personal Access Client',
        '--provider' => 'users',
        '--no-interaction' => true,
    ]);
});

test('public registration endpoint is not exposed', function () {
    $response = $this->postJson($this->routes['register'], [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(404);

    $this->assertDatabaseMissing('users', [
        'email' => 'test@example.com',
    ]);
});

test('user can login with valid credentials', function () {
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => Hash::make('password123'),
    ]);

    $response = $this->postJson($this->routes['login'], [
        'username' => 'test@example.com',
        'password' => 'password123',
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure([
            'user' => ['id', 'email'],
            'access_token',
            'refresh_token',
            'token_type',
        ]);
});

test('user cannot login with invalid credentials', function () {
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('password123'),
    ]);

    $response = $this->postJson($this->routes['login'], [
        'username' => 'test@example.com',
        'password' => 'wrongpassword',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['username']);
});

test('authenticated user can get their profile', function () {
    $user = User::factory()->create();

    Passport::actingAs($user, [], 'api');

    $response = $this->getJson($this->routes['profile']);

    $response->assertStatus(200)
        ->assertJson([
            'id' => $user->id,
            'email' => $user->email,
            'organization_unit_id' => $user->organization_unit_id,
        ]);
});

test('unauthenticated user cannot access protected routes', function () {
    $response = $this->getJson($this->routes['profile']);

    $response->assertStatus(401);
});

test('authenticated user can update own profile name and email', function () {
    $user = User::factory()->create([
        'name' => 'Original Name',
        'email' => 'original@example.com',
    ]);

    Passport::actingAs($user, [], 'api');

    $response = $this->putJson($this->routes['profile'], [
        'name' => 'Updated Name',
        'email' => 'updated@example.com',
    ]);

    $response->assertStatus(200)
        ->assertJson([
            'id' => $user->id,
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
        ]);

    $user->refresh();
    expect($user->name)->toBe('Updated Name');
    expect($user->email)->toBe('updated@example.com');
});

test('profile update ignores protected fields', function () {
    $originalUnit = OrganizationUnit::factory()->create();
    $otherUnit = OrganizationUnit::factory()->create();
    $user = User::factory()->create([
        'organization_unit_id' => $originalUnit->id,
        'force_password_change' => false,
    ]);
    $user->assignRole('supervisor');

    Passport::actingAs($user, [], 'api');

    $response = $this->putJson($this->routes['profile'], [
        'name' => 'Safe Name',
        'organization_unit_id' => $otherUnit->id,
        'role' => 'administrator',
        'force_password_change' => true,
    ]);

    $response->assertStatus(200);

    $user->refresh();
    expect($user->name)->toBe('Safe Name');
    expect($user->organization_unit_id)->toBe($originalUnit->id);
    expect($user->force_password_change)->toBeFalse();
    expect($user->hasRole('supervisor', 'api'))->toBeTrue();
    expect($user->hasRole('administrator', 'api'))->toBeFalse();
});

test('old auth me route is not exposed', function () {
    $user = User::factory()->create();
    Passport::actingAs($user, [], 'api');

    $this->getJson('/api/users/auth/me')->assertStatus(404);
});

test('user can logout', function () {
    $user = User::factory()->create();

    Passport::actingAs($user, [], 'api');

    $response = $this->postJson($this->routes['logout']);

    $response->assertStatus(200)
        ->assertJson([
            'message' => 'Successfully logged out',
        ]);
});

test('user can refresh token', function () {
    $user = User::factory()->create();

    Passport::actingAs($user, [], 'api');

    $response = $this->postJson($this->routes['refresh'], [
        'refresh_token' => 'dummy-refresh-token',
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure([
            'access_token',
            'refresh_token',
            'token_type',
            'message',
        ])
        ->assertJson([
            'token_type' => 'Bearer',
            'message' => 'Token refreshed successfully',
        ]);
});

test('refresh token requires authentication', function () {
    $response = $this->postJson($this->routes['refresh'], [
        'refresh_token' => 'dummy-refresh-token',
    ]);

    $response->assertStatus(401);
});

test('login fails when username not found among user emails', function () {
    $response = $this->postJson($this->routes['login'], [
        'username' => 'nonexistent@example.com',
        'password' => 'somepassword',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['username']);
});

test('user can login with force password change flag', function () {
    $user = User::factory()->create([
        'email' => 'user@example.com',
        'password' => null,
        'force_password_change' => true,
    ]);

    $response = $this->postJson($this->routes['login'], [
        'username' => 'user@example.com',
        'password' => '',
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure([
            'user' => ['id', 'name', 'email'],
            'access_token',
            'refresh_token',
            'token_type',
            'force_password_change',
        ])
        ->assertJson([
            'token_type' => 'Bearer',
            'force_password_change' => true,
        ]);

    $responseData = $response->json();
    expect($responseData['user']['id'])->toBe($user->id);
    expect($responseData['user']['email'])->toBe($user->email);
});

test('user can update password successfully', function () {
    $user = User::factory()->create([
        'password' => null,
        'force_password_change' => true,
    ]);

    $response = $this
        ->actingAs($user, 'api')
        ->postJson($this->routes['updatePassword'], [
            'new_password' => 'newpassword123',
            'new_password_confirmation' => 'newpassword123',
        ]);

    $response->assertStatus(200)
        ->assertJson([
            'message' => 'Contraseña actualizada correctamente.',
        ]);

    $user->refresh();
    expect(Hash::check('newpassword123', $user->password))->toBeTrue();
    expect($user->force_password_change)->toBeFalse();
});

test('update password requires authentication', function () {
    $response = $this->postJson($this->routes['updatePassword'], [
        'new_password' => 'newpassword123',
        'new_password_confirmation' => 'newpassword123',
    ]);

    $response->assertStatus(401);
});

test('update password validates password confirmation', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user, 'api')
        ->postJson($this->routes['updatePassword'], [
            'new_password' => 'newpassword123',
            'new_password_confirmation' => 'differentpassword',
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['new_password']);
});
