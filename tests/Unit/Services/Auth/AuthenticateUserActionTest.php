<?php

use App\Models\User;
use App\DTOs\Auth\LoginData;
use App\Services\Auth\AuthenticateUserAction;
use App\Services\Auth\OAuthPasswordGrantClient;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

uses(Tests\TestCase::class, DatabaseMigrations::class);

beforeEach(function () {
    $this->artisan('passport:client', [
        '--personal' => true,
        '--name' => 'Unit Personal Access Client',
        '--provider' => 'users',
        '--no-interaction' => true,
    ]);

    $this->action = new AuthenticateUserAction(new OAuthPasswordGrantClient);
});

it('authenticates user in testing environment with valid password', function () {
    $user = User::factory()->create([
        'email' => 'unit-user@example.com',
        'password' => Hash::make('password123'),
        'force_password_change' => false,
    ]);

    $result = $this->action->execute(new LoginData('unit-user@example.com', 'password123'));

    expect($result['user']->id)->toBe($user->id);
    expect($result['token_type'])->toBe('Bearer');
    expect($result['force_password_change'])->toBeFalse();
});

it('allows login without password when force password change is enabled', function () {
    $user = User::factory()->create([
        'email' => 'force-change@example.com',
        'password' => null,
        'force_password_change' => true,
    ]);

    $result = $this->action->execute(new LoginData('force-change@example.com', null));

    expect($result['user']->id)->toBe($user->id);
    expect($result['force_password_change'])->toBeTrue();
    expect($result['message'])->toBe(__('messages.login.password_change_required'));
});

it('throws validation exception for invalid password', function () {
    User::factory()->create([
        'email' => 'invalid-pass@example.com',
        'password' => Hash::make('correct-password'),
        'force_password_change' => false,
    ]);

    expect(fn () => $this->action->execute(new LoginData('invalid-pass@example.com', 'wrong-password')))
        ->toThrow(ValidationException::class);
});
