<?php

namespace App\Services\Auth;

use App\Services\Audit\ActivityLogger;

class LogoutAction
{
    public function __construct(
        private ActivityLogger $activityLogger
    ) {}

    public function execute(?object $currentToken): void
    {
        if ($currentToken !== null && method_exists($currentToken, 'revoke')) {
            $currentToken->revoke();
        }

        $this->activityLogger->log('auth.logged_out', null, [
            'token_revoked' => $currentToken !== null,
        ]);
    }
}
