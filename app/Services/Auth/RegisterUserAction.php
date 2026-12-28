<?php

namespace App\Services\Auth;

use App\DTOs\Auth\RegisterUserData;
use App\Models\User;
use App\Services\Audit\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class RegisterUserAction
{
    public function __construct(
        private ActivityLogger $activityLogger
    ) {}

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

            $this->activityLogger->log('user.registered', $user);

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
