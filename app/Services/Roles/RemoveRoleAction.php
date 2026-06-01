<?php

namespace App\Services\Roles;

use App\Models\User;
use App\Services\UserService;

class RemoveRoleAction
{
    public function __construct(
        private UserService $userService
    ) {}

    public function execute(User $user, string $role): User
    {
        return $this->userService->removeRoleFromUser($user, $role);
    }
}
