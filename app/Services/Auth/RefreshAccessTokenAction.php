<?php

namespace App\Services\Auth;

use App\DTOs\Auth\AuthTokenData;
use App\DTOs\Auth\RefreshTokenData;
use App\Exceptions\Auth\TokenCreationNotSupportedException;
use App\Services\Audit\ActivityLogger;

class RefreshAccessTokenAction
{
    public function __construct(
        private ActivityLogger $activityLogger
    ) {}

    /**
     * @return array{access_token:string, refresh_token:int|string, token_type:string, expires_in:int}
     */
    public function execute(RefreshTokenData $data): array
    {
        if (! method_exists($data->authenticatable, 'createToken')) {
            throw new TokenCreationNotSupportedException('The given authenticatable does not support token creation.');
        }

        if ($data->currentToken !== null && method_exists($data->currentToken, 'revoke')) {
            $data->currentToken->revoke();
        }

        $tokenResult = $data->authenticatable->createToken($data->tokenName);
        $tokens = AuthTokenData::fromTokenResult($tokenResult, $data->useTokenModelIdForRefreshToken);

        $this->activityLogger->log('token.refreshed', $data->authenticatable, [
            'token_name' => $data->tokenName,
        ]);

        return $tokens->toArray();
    }
}
