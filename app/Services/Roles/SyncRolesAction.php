<?php

namespace App\Services\Roles;

use App\Models\User;
use App\Services\UserService;

class SyncRolesAction
{
    public function __construct(
        private UserService $userService
    ) {}

    /**
     * @param  array<int, string>  $roles
     */
    public function execute(User $user, array $roles): User
    {
        return $this->userService->syncRolesForUser($user, $roles);
    }
}
