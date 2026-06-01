<?php

namespace App\Services\Users;

use App\Models\User;
use App\Services\UserService;

class UpdateUserAction
{
    public function __construct(
        private UserService $userService
    ) {}

    public function execute(User $user, array $data): User
    {
        return $this->userService->updateUser($user, $data);
    }
}
