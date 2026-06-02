<?php

use App\Models\User;
use App\DTOs\Auth\LoginData;
use App\Services\Auth\AuthenticateUserAction;
use App\Services\Auth\OAuthPasswordGrantClient;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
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
    $this->originalEnv = app()->environment();
});

afterEach(function () {
    app()->detectEnvironment(fn () => $this->originalEnv);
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

it('authenticates user via oauth in non-testing environment', function () {
    app()->detectEnvironment(fn () => 'production');

    $user = User::factory()->create([
        'email' => 'oauth-user@example.com',
        'password' => Hash::make('password123'),
        'force_password_change' => false,
    ]);

    $client = new class extends OAuthPasswordGrantClient
    {
        public function requestToken(array $payload): array
        {
            expect($payload['username'])->toBe('oauth-user@example.com');

            return [
                'access_token' => 'access-token',
                'refresh_token' => 'refresh-token',
                'token_type' => 'Bearer',
                'expires_in' => 3600,
            ];
        }
    };

    $action = new AuthenticateUserAction($client);

    $result = $action->execute(new LoginData('oauth-user@example.com', 'password123'));

    expect($result['user']->id)->toBe($user->id);
    expect($result['access_token'])->toBe('access-token');
    expect($result['refresh_token'])->toBe('refresh-token');
    expect($result['force_password_change'])->toBeFalse();
    expect($result['message'])->toBe(__('messages.login.success'));
});

it('maps oauth request exception into validation error message', function () {
    app()->detectEnvironment(fn () => 'production');

    User::factory()->create([
        'email' => 'oauth-fail@example.com',
        'password' => Hash::make('password123'),
        'force_password_change' => false,
    ]);

    $client = new class extends OAuthPasswordGrantClient
    {
        public function requestToken(array $payload): array
        {
            $response = new Response(new Psr7Response(400, [], json_encode([
                'message' => 'Invalid credentials',
            ])));

            throw new RequestException($response);
        }
    };

    $action = new AuthenticateUserAction($client);

    try {
        $action->execute(new LoginData('oauth-fail@example.com', 'password123'));
        $this->fail('Expected ValidationException was not thrown.');
    } catch (ValidationException $exception) {
        expect($exception->errors()['username'][0])->toBe(['message' => 'Invalid credentials']);
    }
});
