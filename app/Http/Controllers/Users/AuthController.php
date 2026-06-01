<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RefreshTokenRequest;
use App\Http\Resources\Auth\AuthPayloadResource;
use App\Http\Requests\Users\RegisterRequest;
use App\Http\Requests\Users\UpdatePasswordRequest;
use App\Services\Auth\AuthenticateUserAction;
use App\Services\Auth\LogoutAction;
use App\Services\Auth\RefreshAccessTokenAction;
use App\Services\Auth\RegisterUserAction;
use App\Services\Auth\UpdatePasswordAction;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    /**
     * Register a new user
     */
    public function register(RegisterRequest $request, RegisterUserAction $action)
    {
        $data = $action->execute($request->validated());

        return response()->json((new AuthPayloadResource($data))->resolve(), 201);
    }

    /**
     * Login user
     */
    public function login(LoginRequest $request, AuthenticateUserAction $action)
    {
        $data = $action->execute($request->username, $request->password);

        return response()->json((new AuthPayloadResource($data))->resolve());
    }

    /**
     * Logout user (revoke token)
     */
    public function logout(Request $request, LogoutAction $action)
    {
        $action->execute($request->user()->token());

        return response()->json([
            'message' => 'Successfully logged out',
        ]);
    }

    /**
     * Refresh access token using refresh token
     */
    public function refresh(RefreshTokenRequest $request, RefreshAccessTokenAction $action)
    {
        $user = $request->user();

        $tokens = $action->execute(
            $user,
            $request->user()->token(),
            'auth_token'
        );

        return response()->json((new AuthPayloadResource([
            'access_token' => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'],
            'token_type' => $tokens['token_type'],
            'expires_in' => $tokens['expires_in'],
            'message' => 'Token refreshed successfully',
        ]))->resolve());
    }

    /**
     * Get authenticated user
     */
    public function user(Request $request)
    {
        $user = $request->user('api')->load('roles:id,name');

        return response()->json($user);
    }

    /**
     * Update user password
     */
    public function updatePassword(UpdatePasswordRequest $request, UpdatePasswordAction $action)
    {
        $user = $request->user('api');
        $action->execute($user, $request->new_password);

        return response()->json([
            'message' => 'Contraseña actualizada correctamente.',
        ]);
    }
}
