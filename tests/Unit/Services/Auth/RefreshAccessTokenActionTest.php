<?php

use App\DTOs\Auth\RefreshTokenData;
use App\Exceptions\Auth\TokenCreationNotSupportedException;
use App\Services\Audit\ActivityLogger;
use App\Services\Auth\RefreshAccessTokenAction;

it('revokes current token and returns refreshed token payload by default', function () {
    $action = new RefreshAccessTokenAction(new ActivityLogger);

    $tokenResult = (object) [
        'accessToken' => 'new-access-token',
        'accessTokenId' => 'new-refresh-token',
        'tokenType' => 'Bearer',
        'expiresIn' => 3600,
        'token' => (object) ['id' => 987],
    ];

    $authenticatable = new class($tokenResult)
    {
        public function __construct(private object $tokenResult) {}

        public function createToken(string $name): object
        {
            expect($name)->toBe('auth_token');

            return $this->tokenResult;
        }
    };

    $currentToken = new class
    {
        public bool $revoked = false;

        public function revoke(): void
        {
            $this->revoked = true;
        }
    };

    $result = $action->execute(new RefreshTokenData($authenticatable, $currentToken, 'auth_token'));

    expect($currentToken->revoked)->toBeTrue();
    expect($result)->toBe([
        'access_token' => 'new-access-token',
        'refresh_token' => 'new-refresh-token',
        'token_type' => 'Bearer',
        'expires_in' => 3600,
    ]);
});

it('can use token model id as refresh token for employee flow', function () {
    $action = new RefreshAccessTokenAction(new ActivityLogger);

    $tokenResult = (object) [
        'accessToken' => 'employee-access-token',
        'accessTokenId' => 'ignored-refresh-token',
        'tokenType' => 'Bearer',
        'expiresIn' => 7200,
        'token' => (object) ['id' => 456],
    ];

    $authenticatable = new class($tokenResult)
    {
        public function __construct(private object $tokenResult) {}

        public function createToken(string $name): object
        {
            expect($name)->toBe('employee_token');

            return $this->tokenResult;
        }
    };

    $result = $action->execute(new RefreshTokenData(
        $authenticatable,
        null,
        'employee_token',
        true
    ));

    expect($result)->toBe([
        'access_token' => 'employee-access-token',
        'refresh_token' => 456,
        'token_type' => 'Bearer',
        'expires_in' => 7200,
    ]);
});

it('does not fail when current token does not support revoke', function () {
    $action = new RefreshAccessTokenAction(new ActivityLogger);

    $tokenResult = (object) [
        'accessToken' => 'token',
        'accessTokenId' => 'refresh',
        'tokenType' => 'Bearer',
        'expiresIn' => 3600,
        'token' => (object) ['id' => 1],
    ];

    $authenticatable = new class($tokenResult)
    {
        public function __construct(private object $tokenResult) {}

        public function createToken(string $name): object
        {
            return $this->tokenResult;
        }
    };

    $currentToken = new class
    {
        public string $id = 'legacy-token';
    };

    $result = $action->execute(new RefreshTokenData($authenticatable, $currentToken, 'auth_token'));

    expect($result['access_token'])->toBe('token');
    expect($result['refresh_token'])->toBe('refresh');
});

it('throws when authenticatable cannot create tokens', function () {
    $action = new RefreshAccessTokenAction(new ActivityLogger);

    $invalidAuthenticatable = new class
    {
        public string $name = 'invalid';
    };

    expect(fn () => $action->execute(new RefreshTokenData($invalidAuthenticatable, null, 'auth_token')))
        ->toThrow(TokenCreationNotSupportedException::class, 'does not support token creation');
});
