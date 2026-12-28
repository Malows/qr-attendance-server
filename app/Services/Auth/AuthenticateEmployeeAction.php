<?php

namespace App\Services\Auth;

use App\DTOs\Auth\AuthPayload;
use App\DTOs\Auth\AuthTokenData;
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
            $tokens = AuthTokenData::fromTokenResult(
                $employee->createToken('employee_token'),
                useTokenModelIdForRefreshToken: true,
                tokenType: 'Bearer',
                expiresIn: (int) config('passport.tokens_expire_in', 21600)
            );

            $message = ! $data->password
                ? __('messages.login.password_change_required')
                : __('messages.login.success');

            return AuthPayload::withSubject('employee', $employee, $tokens, $message, true)->toArray();
        }

        try {
            $tokens = $this->tokenIssuer->issueEmployeeToken($data);
        } catch (RequestException $e) {
            throw ValidationException::withMessages([
                'username' => [$this->tokenIssuer->errorMessage($e)],
            ]);
        }

        return AuthPayload::withSubject(
            'employee',
            $employee,
            $tokens,
            __('messages.login.success'),
            $employee->force_password_change
        )->toArray();
    }
}
