<?php

namespace App\Services\Roles;

use App\Models\User;
use App\Services\UserService;

class GivePermissionAction
{
    public function __construct(
        private UserService $userService
    ) {}

    public function execute(User $user, string $permission): User
    {
        return $this->userService->givePermissionToUser($user, $permission);
    }
}
