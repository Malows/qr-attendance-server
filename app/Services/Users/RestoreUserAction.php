<?php

namespace App\Services\Users;

use App\Models\User;

class RestoreUserAction
{
    public function execute(User $user): User
    {
        $user->restore();

        return $user;
    }
}
