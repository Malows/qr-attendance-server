<?php

namespace App\DTOs\Auth;

class RefreshTokenData
{
    public function __construct(
        public readonly object $authenticatable,
        public readonly ?object $currentToken,
        public readonly string $tokenName,
        public readonly bool $useTokenModelIdForRefreshToken = false
    ) {}
}
