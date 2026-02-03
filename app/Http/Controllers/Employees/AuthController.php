<?php

namespace App\Http\Controllers\Employees;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employees\UpdatePasswordRequest;
use App\Http\Requests\RefreshTokenRequest;
use App\Models\Employee;
use App\Traits\HasTranslatedResponses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use HasTranslatedResponses;

    /**
     * Login employee with email and password
     * Employees authenticate separately from Users using employee guard
     */
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'nullable|string',
        ]);

        // Check if employee exists and is active
        $employee = Employee::where('is_active', true)
            ->where(function ($query) use ($request) {
                $query->where('email', $request->username)
                    ->orWhere('employee_code', $request->username);
            })
            ->first();

        if (! $employee) {
            throw ValidationException::withMessages([
                'username' => [__('messages.login.employee_not_found')],
            ]);
        }

        // In testing environment or force password change, use direct authentication
        if (app()->environment('testing') || $employee->force_password_change) {
            // Special handling for force_password_change
            if ($employee->force_password_change) {
                // Allow login without password for password reset flow
                if (! $request->password) {
                    // Create a temporary token for password change
                    $tokenResult = $employee->createToken('employee_token');

                    return response()->json([
                        'employee' => $employee,
                        'access_token' => $tokenResult->accessToken,
                        'refresh_token' => $tokenResult->token->id, // @phpstan-ignore-line
                        'token_type' => 'Bearer',
                        'expires_in' => config('passport.tokens_expire_in', 21600),
                        'force_password_change' => true,
                        'message' => __('messages.login.password_change_required'),
                    ]);
                }
            }

            // Normal authentication - password is required
            if (! $employee->force_password_change) {
                $hasPassword = $request->has('password');
                $matchPassword = Hash::check($request->get('password', null), $employee->password);

                if (! $hasPassword || ! $matchPassword) {
                    throw ValidationException::withMessages([
                        'username' => [__('messages.login.invalid_credentials')],
                    ]);
                }
            }

            // Create token for employee using employee guard
            $tokenResult = $employee->createToken('employee_token');

            return response()->json([
                'employee' => $employee,
                'access_token' => $tokenResult->accessToken,
                'refresh_token' => $tokenResult->token->id, // @phpstan-ignore-line
                'token_type' => 'Bearer',
                'expires_in' => config('passport.tokens_expire_in', 21600),
                'force_password_change' => $employee->force_password_change,
                'message' => __('messages.login.success'),
            ]);
        }

        // Use OAuth password grant for production
        $http = new \GuzzleHttp\Client;

        try {
            $response = $http->post(config('services.passport.login_endpoint'), [
                'form_params' => [
                    'grant_type' => 'password',
                    'client_id' => config('services.passport.employees_client_id'),
                    'client_secret' => config('services.passport.employees_client_secret'),
                    'username' => $request->username,
                    'password' => $request->password,
                    'provider' => 'employees',
                    'scope' => '',
                ],
            ]);

            $tokenData = json_decode((string) $response->getBody(), true);

            return response()->json([
                'employee' => $employee,
                'access_token' => $tokenData['access_token'],
                'refresh_token' => $tokenData['refresh_token'],
                'token_type' => $tokenData['token_type'],
                'expires_in' => $tokenData['expires_in'],
                'force_password_change' => $employee->force_password_change,
                'message' => __('messages.login.success'),
            ]);
        } catch (\GuzzleHttp\Exception\ClientException $e) {
            $response = $e->getResponse();
            $body = json_decode($response->getBody(), true);

            throw ValidationException::withMessages([
                'username' => [$body['message'] ?? __('messages.login.invalid_credentials')],
            ]);
        }
    }

    /**
     * Logout employee (revoke token)
     */
    public function logout(Request $request)
    {
        $token = $request->user('employee')->token();

        if ($token instanceof \Laravel\Passport\Token) {
            $token->revoke();
        }

        return response()->json([
            'message' => __('messages.logout.success'),
        ]);
    }

    /**
     * Refresh access token using refresh token
     */
    public function refresh(RefreshTokenRequest $request)
    {
        // Get the employee from the current token
        $employee = $request->user('employee');

        // Revoke the old token
        $token = $request->user('employee')->token();
        if ($token instanceof \Laravel\Passport\Token) {
            $token->revoke();
        }

        // Create token for employee using employee guard
        $tokenResult = $employee->createToken('employee_token');

        // Get data from the token model
        $accessToken = $tokenResult->accessToken;

        // These might not exist on PersonalAccessTokenResult, but keeping as is
        // with ignores if needed
        $refreshToken = $tokenResult->accessTokenId;
        $tokenType = $tokenResult->tokenType;
        $expiresIn = $tokenResult->expiresIn;

        // Get refresh token from the token model
        $refreshToken = $tokenResult->token->id; // @phpstan-ignore-line

        return response()->json([
            'employee' => $employee,
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'token_type' => $tokenType,
            'expires_in' => $expiresIn,
            'message' => 'Token refreshed successfully',
        ]);
    }

    /**
     * Get authenticated employee information
     */
    public function me(Request $request)
    {
        // The authenticated employee from the employee guard
        $employee = $request->user('employee');

        return response()->json(['data' => $employee]);
    }

    /**
     * Update employee password
     */
    public function updatePassword(UpdatePasswordRequest $request)
    {
        $employee = $request->user('employee');

        $employee->password = Hash::make($request->new_password);
        $employee->force_password_change = false;
        $employee->save();

        return response()->json([
            'message' => 'Contraseña actualizada correctamente.',
        ]);
    }
}
