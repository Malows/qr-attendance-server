<?php

namespace App\Services\Auth;

class LogoutAction
{
    public function execute(?object $currentToken): void
    {
        if ($currentToken !== null && method_exists($currentToken, 'revoke')) {
            $currentToken->revoke();
        }

        if (function_exists('activity') && app()->bound('config')) {
            activity()
                ->withProperties([
                    'token_revoked' => $currentToken !== null,
                ])
                ->log('auth.logged_out');
        }
    }
}
