<?php

namespace App\Http\Controllers\Employees;

use App\DTOs\Auth\LoginData;
use App\DTOs\Auth\RefreshTokenData;
use App\DTOs\Auth\UpdatePasswordData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Employees\LoginRequest;
use App\Http\Requests\Employees\UpdatePasswordRequest;
use App\Http\Requests\RefreshTokenRequest;
use App\Http\Resources\Auth\AuthPayloadResource;
use App\Services\Auth\AuthenticateEmployeeAction;
use App\Services\Auth\LogoutAction;
use App\Services\Auth\RefreshAccessTokenAction;
use App\Services\Auth\UpdatePasswordAction;
use App\Traits\HasTranslatedResponses;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    use HasTranslatedResponses;

    /**
     * Login employee with email and password
     * Employees authenticate separately from Users using employee guard
     */
    public function login(LoginRequest $request, AuthenticateEmployeeAction $action)
    {
        $data = $action->execute(LoginData::fromArray($request->only(['username', 'password'])));

        return response()->json((new AuthPayloadResource($data))->resolve());
    }

    /**
     * Logout employee (revoke token)
     */
    public function logout(Request $request, LogoutAction $action)
    {
        $action->execute($request->user('employee')->token());

        return response()->json([
            'message' => __('messages.logout.success'),
        ]);
    }

    /**
     * Refresh access token using refresh token
     */
    public function refresh(RefreshTokenRequest $request, RefreshAccessTokenAction $action)
    {
        $employee = $request->user('employee');

        $tokens = $action->execute(
            new RefreshTokenData(
                $employee,
                $request->user('employee')->token(),
                'employee_token',
                true
            )
        );

        return response()->json((new AuthPayloadResource([
            'employee' => $employee,
            'access_token' => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'],
            'token_type' => $tokens['token_type'],
            'expires_in' => $tokens['expires_in'],
            'message' => 'Token refreshed successfully',
        ]))->resolve());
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
    public function updatePassword(UpdatePasswordRequest $request, UpdatePasswordAction $action)
    {
        $employee = $request->user('employee');
        $action->execute(new UpdatePasswordData($employee, $request->new_password));

        return response()->json([
            'message' => 'Contraseña actualizada correctamente.',
        ]);
    }
}
