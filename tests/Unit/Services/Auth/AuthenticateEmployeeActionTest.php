<?php

use App\DTOs\Auth\LoginData;
use App\Models\Employee;
use App\Models\User;
use App\Services\Auth\AuthenticateEmployeeAction;
use App\Services\Auth\OAuthPasswordGrantClient;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class, DatabaseMigrations::class);

beforeEach(function () {
    $this->artisan('passport:client', [
        '--personal' => true,
        '--name' => 'Unit Employee Personal Access Client',
        '--provider' => 'employees',
        '--no-interaction' => true,
    ]);

    $this->owner = User::factory()->create();
    $this->action = new AuthenticateEmployeeAction(new OAuthPasswordGrantClient);
    $this->originalEnv = app()->environment();
});

afterEach(function () {
    app()->detectEnvironment(fn () => $this->originalEnv);
});

it('authenticates employee in testing environment with valid password', function () {
    $employee = Employee::factory()->create([
        'user_id' => $this->owner->id,
        'email' => 'employee-unit@example.com',
        'password' => Hash::make('password123'),
        'is_active' => true,
        'force_password_change' => false,
    ]);

    $result = $this->action->execute(new LoginData('employee-unit@example.com', 'password123'));

    expect($result['employee']->id)->toBe($employee->id);
    expect($result['token_type'])->toBe('Bearer');
    expect($result['force_password_change'])->toBeFalse();
});

it('allows employee login without password when force password change is enabled', function () {
    $employee = Employee::factory()->create([
        'user_id' => $this->owner->id,
        'email' => 'employee-force-change@example.com',
        'password' => null,
        'is_active' => true,
        'force_password_change' => true,
    ]);

    $result = $this->action->execute(new LoginData('employee-force-change@example.com', null));

    expect($result['employee']->id)->toBe($employee->id);
    expect($result['force_password_change'])->toBeTrue();
    expect($result['message'])->toBe(__('messages.login.password_change_required'));
});

it('throws validation exception when employee is not found or inactive', function () {
    Employee::factory()->create([
        'user_id' => $this->owner->id,
        'email' => 'inactive-employee@example.com',
        'password' => Hash::make('password123'),
        'is_active' => false,
    ]);

    expect(fn () => $this->action->execute(new LoginData('inactive-employee@example.com', 'password123')))
        ->toThrow(ValidationException::class);
});

it('authenticates employee via oauth in non-testing environment', function () {
    app()->detectEnvironment(fn () => 'production');

    $employee = Employee::factory()->create([
        'user_id' => $this->owner->id,
        'email' => 'oauth-employee@example.com',
        'password' => Hash::make('password123'),
        'is_active' => true,
        'force_password_change' => false,
    ]);

    $client = new class extends OAuthPasswordGrantClient
    {
        public function requestToken(array $payload): array
        {
            expect($payload['provider'])->toBe('employees');

            return [
                'access_token' => 'access-token',
                'refresh_token' => 'refresh-token',
                'token_type' => 'Bearer',
                'expires_in' => 3600,
            ];
        }
    };

    $action = new AuthenticateEmployeeAction($client);

    $result = $action->execute(new LoginData('oauth-employee@example.com', 'password123'));

    expect($result['employee']->id)->toBe($employee->id);
    expect($result['access_token'])->toBe('access-token');
    expect($result['refresh_token'])->toBe('refresh-token');
    expect($result['force_password_change'])->toBeFalse();
    expect($result['message'])->toBe(__('messages.login.success'));
});

it('maps oauth request exception into validation error message', function () {
    app()->detectEnvironment(fn () => 'production');

    Employee::factory()->create([
        'user_id' => $this->owner->id,
        'email' => 'oauth-employee-fail@example.com',
        'password' => Hash::make('password123'),
        'is_active' => true,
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

    $action = new AuthenticateEmployeeAction($client);

    try {
        $action->execute(new LoginData('oauth-employee-fail@example.com', 'password123'));
        $this->fail('Expected ValidationException was not thrown.');
    } catch (ValidationException $exception) {
        expect($exception->errors()['username'][0])->toBe('Invalid credentials');
    }
});
