<?php

namespace App\Services\Auth;

use App\DTOs\Auth\LoginData;
use App\Models\Employee;
use Illuminate\Http\Client\RequestException;
use Illuminate\Validation\ValidationException;

class AuthenticateEmployeeAction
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
        $employee = Employee::where('is_active', true)
            ->where(function ($query) use ($data) {
                $query->where('email', $data->username)
                    ->orWhere('employee_code', $data->username);
            })
            ->first();

        if (! $employee) {
            throw ValidationException::withMessages([
                'username' => [__('messages.login.employee_not_found')],
            ]);
        }

        if ($employee->force_password_change) {
            $tokenResult = $employee->createToken('employee_token');

            return [
                'employee' => $employee,
                'access_token' => $tokenResult->accessToken,
                'refresh_token' => $tokenResult->token->id, // @phpstan-ignore-line
                'token_type' => 'Bearer',
                'expires_in' => config('passport.tokens_expire_in', 21600),
                'force_password_change' => true,
                'message' => ! $data->password
                    ? __('messages.login.password_change_required')
                    : __('messages.login.success'),
            ];
        }

        try {
            $tokenData = $this->tokenIssuer->issueEmployeeToken($data);
        } catch (RequestException $e) {
            throw ValidationException::withMessages([
                'username' => [$this->tokenIssuer->errorMessage($e)],
            ]);
        }

        return [
            'employee' => $employee,
            'access_token' => $tokenData['access_token'],
            'refresh_token' => $tokenData['refresh_token'],
            'token_type' => $tokenData['token_type'],
            'expires_in' => $tokenData['expires_in'],
            'force_password_change' => $employee->force_password_change,
            'message' => __('messages.login.success'),
        ];
    }
}
