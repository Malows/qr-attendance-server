<?php

namespace App\DTOs\Auth;

class AuthTokenData
{
    public function __construct(
        public readonly string $accessToken,
        public readonly string|int $refreshToken,
        public readonly string $tokenType,
        public readonly int $expiresIn
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) $data['access_token'],
            is_int($data['refresh_token']) || is_string($data['refresh_token'])
                ? $data['refresh_token']
                : (string) $data['refresh_token'],
            (string) $data['token_type'],
            (int) $data['expires_in']
        );
    }

    public static function fromTokenResult(
        object $tokenResult,
        bool $useTokenModelIdForRefreshToken = false,
        ?string $tokenType = null,
        ?int $expiresIn = null
    ): self {
        $refreshToken = $useTokenModelIdForRefreshToken
            ? $tokenResult->token->id
            : $tokenResult->accessTokenId;

        return new self(
            (string) $tokenResult->accessToken,
            $refreshToken,
            $tokenType ?? (string) ($tokenResult->tokenType ?? 'Bearer'),
            $expiresIn ?? (int) ($tokenResult->expiresIn ?? config('passport.tokens_expire_in', 21600))
        );
    }

    /**
     * @return array{access_token:string, refresh_token:int|string, token_type:string, expires_in:int}
     */
    public function toArray(): array
    {
        return [
            'access_token' => $this->accessToken,
            'refresh_token' => $this->refreshToken,
            'token_type' => $this->tokenType,
            'expires_in' => $this->expiresIn,
        ];
    }
}
