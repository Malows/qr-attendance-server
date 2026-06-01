<?php

use App\Models\Employee;
use App\Models\User;
use App\DTOs\Auth\LoginData;
use App\Services\Auth\AuthenticateEmployeeAction;
use App\Services\Auth\OAuthPasswordGrantClient;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

uses(Tests\TestCase::class, DatabaseMigrations::class);

beforeEach(function () {
    $this->artisan('passport:client', [
        '--personal' => true,
        '--name' => 'Unit Employee Personal Access Client',
        '--provider' => 'employees',
        '--no-interaction' => true,
    ]);

    $this->owner = User::factory()->create();
    $this->action = new AuthenticateEmployeeAction(new OAuthPasswordGrantClient);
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
