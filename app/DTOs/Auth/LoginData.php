<?php

namespace App\DTOs\Auth;

class LoginData
{
    public function __construct(
        public readonly string $username,
        public readonly ?string $password
    ) {}

    /**
     * @param  array{username:string, password?:string|null}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['username'],
            $data['password'] ?? null
        );
    }
}
