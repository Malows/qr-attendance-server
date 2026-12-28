<?php

namespace App\Services\Auth;

use App\DTOs\Auth\LoginData;
use App\Models\Employee;
use App\Models\User;
use App\Services\Auth\Concerns\ExtractsOAuthErrorMessage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class TestingLoginTokenIssuer implements LoginTokenIssuer
{
    use ExtractsOAuthErrorMessage;

    public function issueUserToken(LoginData $data): array
    {
        $user = User::where('email', $data->username)->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'username' => [__('messages.login.invalid_credentials')],
            ]);
        }

        if (! $user->force_password_change && ! Hash::check((string) $data->password, (string) $user->password)) {
            throw ValidationException::withMessages([
                'username' => [__('messages.login.invalid_credentials')],
            ]);
        }

        return $this->tokenPayload($user->createToken('user_token'));
    }

    public function issueEmployeeToken(LoginData $data): array
    {
        $employee = Employee::where('is_active', true)
            ->where(function ($query) use ($data): void {
                $query->where('email', $data->username)
                    ->orWhere('employee_code', $data->username);
            })
            ->first();

        if (! $employee) {
            throw ValidationException::withMessages([
                'username' => [__('messages.login.employee_not_found')],
            ]);
        }

        if (! $employee->force_password_change && ! Hash::check((string) $data->password, (string) $employee->password)) {
            throw ValidationException::withMessages([
                'username' => [__('messages.login.invalid_credentials')],
            ]);
        }

        return $this->tokenPayload($employee->createToken('employee_token'));
    }

    /**
     * @return array{access_token:string, refresh_token:int|string, token_type:string, expires_in:int}
     */
    private function tokenPayload(object $tokenResult): array
    {
        return [
            'access_token' => $tokenResult->accessToken,
            'refresh_token' => $tokenResult->token->id,
            'token_type' => 'Bearer',
            'expires_in' => config('passport.tokens_expire_in', 21600),
        ];
    }
}
