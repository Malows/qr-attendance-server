<?php

namespace App\Services\Auth;

use App\DTOs\Auth\RegisterUserData;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class RegisterUserAction
{
    /**
     * @return array<string, mixed>
     */
    public function execute(RegisterUserData $data): array
    {
        return DB::transaction(function () use ($data): array {
            $user = User::create([
                'name' => $data->name,
                'email' => $data->email,
                'password' => Hash::make($data->password),
            ]);

            $supervisorRole = Role::findByName('supervisor', 'api');
            $user->assignRole($supervisorRole);

            if (function_exists('activity') && app()->bound('config')) {
                activity()
                    ->performedOn($user)
                    ->log('user.registered');
            }

            $tokenResult = $user->createToken('auth_token');

            return [
                'user' => $user,
                'access_token' => $tokenResult->accessToken,
                'refresh_token' => $tokenResult->accessTokenId,
                'token_type' => $tokenResult->tokenType,
                'expires_in' => $tokenResult->expiresIn,
            ];
        });
    }
}
