<?php

namespace App\Http\Controllers\Users;

use App\DTOs\Auth\AuthPayload;
use App\DTOs\Auth\AuthTokenData;
use App\DTOs\Auth\LoginData;
use App\DTOs\Auth\RefreshTokenData;
use App\DTOs\Auth\UpdatePasswordData;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RefreshTokenRequest;
use App\Http\Requests\Users\UpdatePasswordRequest;
use App\Http\Requests\Users\UpdateProfileRequest;
use App\Http\Resources\Auth\AuthPayloadResource;
use App\Http\Resources\User\UserResource;
use App\Services\Auth\AuthenticateUserAction;
use App\Services\Auth\LogoutAction;
use App\Services\Auth\RefreshAccessTokenAction;
use App\Services\Auth\UpdatePasswordAction;
use App\Services\Users\UpdateUserAction;
use Illuminate\Http\Request;

class AuthController extends Controller
{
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

        return response()->json(
            AuthPayload::tokens(
                AuthTokenData::fromArray($tokens),
                __('messages.responses.token_refreshed')
            )->toArray()
        );
    }

    /**
     * Get authenticated user profile
     */
    public function profile(Request $request)
    {
        $user = $request->user('api')->load('roles:id,name');

        return response()->json((new UserResource($user))->resolve());
    }

    /**
     * Update authenticated user profile (name and email only)
     */
    public function updateProfile(
        UpdateProfileRequest $request,
        UpdateUserAction $action
    ) {
        $user = $action->execute($request->user('api'), $request->validated());

        return response()->json((new UserResource($user))->resolve());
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
