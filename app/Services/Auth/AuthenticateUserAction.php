<?php

namespace App\Services\Auth;

use App\DTOs\Auth\LoginData;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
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
        if (app()->environment('testing')) {
            return $this->authenticateInTestingEnvironment($data);
        }

        try {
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
        } catch (RequestException $e) {
            Log::error('Login failed', ['error' => $e->getMessage()]);

            throw ValidationException::withMessages([
                'username' => [$this->oAuthClient->errorMessage($e)],
            ]);
        } catch (ModelNotFoundException) {
            throw ValidationException::withMessages([
                'username' => [__('messages.login.invalid_credentials')],
            ]);
        }

        return [
            'user' => $user,
            'access_token' => $tokenData['access_token'],
            'refresh_token' => $tokenData['refresh_token'],
            'token_type' => $tokenData['token_type'],
            'expires_in' => $tokenData['expires_in'],
            'force_password_change' => $user->force_password_change ?? false,
            'message' => __('messages.login.success'),
        ];
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function authenticateInTestingEnvironment(LoginData $data): array
    {
        $user = User::where('email', $data->username)
            ->with('roles:id,name')
            ->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'username' => [__('messages.login.invalid_credentials')],
            ]);
        }

        if ($user->force_password_change && ! $data->password) {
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
}
