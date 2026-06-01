<?php

namespace App\Services\Auth;

use InvalidArgumentException;

class RefreshAccessTokenAction
{
    /**
     * @return array{access_token:string, refresh_token:int|string, token_type:string, expires_in:int}
     */
    public function execute(
        object $authenticatable,
        ?object $currentToken,
        string $tokenName,
        bool $useTokenModelIdForRefreshToken = false
    ): array {
        if (! method_exists($authenticatable, 'createToken')) {
            throw new InvalidArgumentException('The given authenticatable does not support token creation.');
        }

        if ($currentToken !== null && method_exists($currentToken, 'revoke')) {
            $currentToken->revoke();
        }

        $tokenResult = $authenticatable->createToken($tokenName);

        $refreshToken = $useTokenModelIdForRefreshToken
            ? $tokenResult->token->id // @phpstan-ignore-line
            : $tokenResult->accessTokenId;

        return [
            'access_token' => $tokenResult->accessToken,
            'refresh_token' => $refreshToken,
            'token_type' => $tokenResult->tokenType,
            'expires_in' => $tokenResult->expiresIn,
        ];
    }
}
