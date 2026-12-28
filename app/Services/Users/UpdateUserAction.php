<?php

namespace App\Services\Users;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UpdateUserAction
{
    public function execute(User $user, array $data): User
    {
        $role = $data['role'] ?? null;
        unset($data['role']);

        $user->fill($data);

        if (isset($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        if ($role !== null) {
            $user->syncRoles([$role]);
        }

        return $user->load('roles:id,name');
    }
}
