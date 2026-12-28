<?php

namespace App\DTOs\Auth;

class UpdatePasswordData
{
    public function __construct(
        public readonly object $authenticatable,
        public readonly string $newPassword
    ) {}
}
