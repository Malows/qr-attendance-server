<?php

namespace App\Services\Auth;

use App\DTOs\Auth\LoginData;
use App\Models\User;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AuthenticateUserAction
{
    public function __construct(
        private LoginTokenIssuer $tokenIssuer
    ) {}

    /**
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function execute(LoginData $data): array
    {
        try {
            $tokenData = $this->tokenIssuer->issueUserToken($data);
        } catch (RequestException $e) {
            Log::error('Login failed', ['error' => $e->getMessage()]);

            throw ValidationException::withMessages([
                'username' => [$this->tokenIssuer->errorMessage($e)],
            ]);
        }

        $user = User::where('email', $data->username)
            ->with('roles:id,name')
            ->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'username' => [__('messages.login.invalid_credentials')],
            ]);
        }

        $forcePasswordChange = $user->force_password_change ?? false;

        return [
            'user' => $user,
            'access_token' => $tokenData['access_token'],
            'refresh_token' => $tokenData['refresh_token'],
            'token_type' => $tokenData['token_type'],
            'expires_in' => $tokenData['expires_in'],
            'force_password_change' => $forcePasswordChange,
            'message' => $forcePasswordChange && ! $data->password
                ? __('messages.login.password_change_required')
                : __('messages.login.success'),
        ];
    }
}
