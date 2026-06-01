<?php

namespace App\Services\Users;

use App\Services\UserService;
use Illuminate\Database\Eloquent\Collection;

class ListUsersAction
{
    public function __construct(
        private UserService $userService
    ) {}

    public function execute(array $filters): Collection
    {
        return $this->userService->getUsersQuery($filters)->get();
    }
}
