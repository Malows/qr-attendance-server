<?php

namespace App\Services\Users;

use App\Models\User;

class ForceDeleteUserAction
{
    public function execute(User $user): void
    {
        $user->forceDelete();
    }
}
