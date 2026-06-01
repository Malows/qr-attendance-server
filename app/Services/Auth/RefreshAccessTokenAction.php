<?php

namespace App\Services\Auth;

use App\DTOs\Auth\RefreshTokenData;
use App\Exceptions\Auth\TokenCreationNotSupportedException;

class RefreshAccessTokenAction
{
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

        $refreshToken = $data->useTokenModelIdForRefreshToken
            ? $tokenResult->token->id // @phpstan-ignore-line
            : $tokenResult->accessTokenId;

        if (function_exists('activity') && app()->bound('config')) {
            activity()
                ->performedOn($data->authenticatable)
                ->withProperties([
                    'token_name' => $data->tokenName,
                ])
                ->log('token.refreshed');
        }

        return [
            'access_token' => $tokenResult->accessToken,
            'refresh_token' => $refreshToken,
            'token_type' => $tokenResult->tokenType,
            'expires_in' => $tokenResult->expiresIn,
        ];
    }
}
