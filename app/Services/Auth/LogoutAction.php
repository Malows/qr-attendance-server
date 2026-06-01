<?php

namespace App\Services\Auth;

class LogoutAction
{
    public function execute(?object $currentToken): void
    {
        if ($currentToken !== null && method_exists($currentToken, 'revoke')) {
            $currentToken->revoke();
        }
    }
}
