<?php

namespace App\Services\Users;

use App\Models\User;

class ShowUserDetailsAction
{
    public function execute(User $user): User
    {
        return $user->load(['roles:id,name', 'permissions:id,name']);
    }
}
