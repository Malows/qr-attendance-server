<?php

namespace App\Services\Users;

use App\Services\Users\Queries\UserQuery;
use Illuminate\Database\Eloquent\Collection;

class ListUsersAction
{
    public function __construct(
        private UserQuery $query
    ) {}

    public function execute(array $filters): Collection
    {
        return $this->query->build($filters)->get();
    }
}
