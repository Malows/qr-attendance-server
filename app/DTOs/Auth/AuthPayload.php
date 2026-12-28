<?php

namespace App\DTOs\Auth;

class AuthPayload
{
    /**
     * @param  array<string, mixed>  $payload
     */
    private function __construct(
        private readonly array $payload
    ) {}

    public static function tokens(AuthTokenData $tokens, string $message): self
    {
        return new self([
            ...$tokens->toArray(),
            'message' => $message,
        ]);
    }

    public static function withSubject(
        string $subjectKey,
        object $subject,
        AuthTokenData $tokens,
        string $message,
        ?bool $forcePasswordChange = null
    ): self {
        $payload = [$subjectKey => $subject];

        foreach ($tokens->toArray() as $key => $value) {
            $payload[$key] = $value;
        }

        if ($forcePasswordChange !== null) {
            $payload['force_password_change'] = $forcePasswordChange;
        }

        $payload['message'] = $message;

        return new self($payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->payload;
    }
}
