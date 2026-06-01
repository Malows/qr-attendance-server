<?php

namespace App\Services\Users;

use App\Models\User;
use App\Services\UserService;

class CreateUserAction
{
    public function __construct(
        private UserService $userService
    ) {}

    public function execute(array $data): User
    {
        return $this->userService->createUser($data);
    }
}
