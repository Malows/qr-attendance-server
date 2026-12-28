<?php

use App\DTOs\Auth\UpdatePasswordData;
use App\Exceptions\Auth\AuthenticatableNotPersistableException;
use App\Models\User;
use App\Services\Audit\ActivityLogger;
use App\Services\Auth\UpdatePasswordAction;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

uses(TestCase::class, DatabaseMigrations::class);

it('updates password and clears force_password_change', function () {
    $user = User::factory()->create([
        'password' => Hash::make('old-password'),
        'force_password_change' => true,
    ]);

    $action = new UpdatePasswordAction(new ActivityLogger);
    $action->execute(new UpdatePasswordData($user, 'new-password'));

    $user->refresh();

    expect(Hash::check('new-password', $user->password))->toBeTrue();
    expect($user->force_password_change)->toBeFalse();
});

it('throws when authenticatable cannot be persisted', function () {
    $action = new UpdatePasswordAction(new ActivityLogger);

    $authenticatable = new class
    {
        public string $password = 'value';

        public bool $force_password_change = true;
    };

    expect(fn () => $action->execute(new UpdatePasswordData($authenticatable, 'new-password')))
        ->toThrow(AuthenticatableNotPersistableException::class);
});
