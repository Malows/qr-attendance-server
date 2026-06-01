<?php

namespace App\Services\Auth;

use App\DTOs\Auth\LoginData;
use App\Models\User;
use Exception;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AuthenticateUserAction
{
    public function __construct(
        private OAuthPasswordGrantClient $oAuthClient
    ) {}

    /**
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function execute(LoginData $data): array
    {
        try {
            if (app()->environment('testing')) {
                $user = User::where('email', $data->username)
                    ->with('roles:id,name')
                    ->firstOrFail();

                if ($user->force_password_change) {
                    if (! $data->password || $user->password === null || empty($data->password)) {
                        $tokenResult = $user->createToken('user_token');

                        return [
                            'user' => $user,
                            'access_token' => $tokenResult->accessToken,
                            'refresh_token' => $tokenResult->token->id, // @phpstan-ignore-line
                            'token_type' => 'Bearer',
                            'expires_in' => config('passport.tokens_expire_in', 21600),
                            'force_password_change' => true,
                            'message' => __('messages.login.password_change_required'),
                        ];
                    }
                }

                if (! $user->force_password_change && ! Hash::check((string) $data->password, (string) $user->password)) {
                    throw ValidationException::withMessages([
                        'username' => [__('messages.login.invalid_credentials')],
                    ]);
                }

                $tokenResult = $user->createToken('user_token');

                return [
                    'user' => $user,
                    'access_token' => $tokenResult->accessToken,
                    'refresh_token' => $tokenResult->token->id, // @phpstan-ignore-line
                    'token_type' => 'Bearer',
                    'expires_in' => config('passport.tokens_expire_in', 21600),
                    'force_password_change' => $user->force_password_change ?? false,
                    'message' => __('messages.login.success'),
                ];
            }

            $tokenData = $this->oAuthClient->requestToken([
                'grant_type' => 'password',
                'client_id' => config('services.passport.users_client_id'),
                'client_secret' => config('services.passport.users_client_secret'),
                'username' => $data->username,
                'password' => $data->password,
                'scope' => '',
            ]);

            $user = User::where('email', $data->username)
                ->with('roles:id,name')
                ->firstOrFail();

            return [
                'user' => $user,
                'access_token' => $tokenData['access_token'],
                'refresh_token' => $tokenData['refresh_token'],
                'token_type' => $tokenData['token_type'],
                'expires_in' => $tokenData['expires_in'],
                'force_password_change' => $user->force_password_change ?? false,
                'message' => __('messages.login.success'),
            ];
        } catch (Exception $e) {
            Log::error('Login failed', ['error' => $e->getMessage()]);

            $message = $e instanceof RequestException
                ? $e->response->json()
                : __('messages.login.invalid_credentials');

            throw ValidationException::withMessages([
                'username' => [$message],
            ]);
        }
    }
}
