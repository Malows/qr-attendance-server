<?php

namespace App\Services\Users;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class CreateUserAction
{
    public function execute(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'force_password_change' => $data['force_password_change'] ?? false,
                'email_verified_at' => now(),
                'organization_unit_id' => $data['organization_unit_id'] ?? null,
            ]);

            $roleName = $data['role'] ?? 'supervisor';
            $user->assignRole(Role::findByName($roleName, 'api'));

            return $user->load('roles:id,name');
        });
    }
}
