<?php

namespace App\Http\Controllers\Users;

use App\DTOs\Auth\LoginData;
use App\DTOs\Auth\RefreshTokenData;
use App\DTOs\Auth\RegisterUserData;
use App\DTOs\Auth\UpdatePasswordData;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RefreshTokenRequest;
use App\Http\Requests\Users\RegisterRequest;
use App\Http\Requests\Users\UpdatePasswordRequest;
use App\Http\Resources\Auth\AuthPayloadResource;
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
        $data = $action->execute(RegisterUserData::fromArray($request->validated()));

        return response()->json((new AuthPayloadResource($data))->resolve(), 201);
    }

    /**
     * Login user
     */
    public function login(LoginRequest $request, AuthenticateUserAction $action)
    {
        $data = $action->execute(LoginData::fromArray($request->only(['username', 'password'])));

        return response()->json((new AuthPayloadResource($data))->resolve());
    }

    /**
     * Logout user (revoke token)
     */
    public function logout(Request $request, LogoutAction $action)
    {
        $action->execute($request->user()->token());

        return response()->json([
            'message' => __('messages.responses.user_logged_out'),
        ]);
    }

    /**
     * Refresh access token using refresh token
     */
    public function refresh(RefreshTokenRequest $request, RefreshAccessTokenAction $action)
    {
        $user = $request->user();

        $tokens = $action->execute(
            new RefreshTokenData(
                $user,
                $request->user()->token(),
                'auth_token'
            )
        );

        return response()->json((new AuthPayloadResource([
            'access_token' => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'],
            'token_type' => $tokens['token_type'],
            'expires_in' => $tokens['expires_in'],
            'message' => __('messages.responses.token_refreshed'),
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
        $action->execute(new UpdatePasswordData($user, $request->new_password));

        return response()->json([
            'message' => __('messages.responses.password_updated'),
        ]);
    }
}
