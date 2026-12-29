<?php

namespace App\Services\Users;

use App\Models\User;
use App\Services\Users\Queries\UserQuery;
use Illuminate\Database\Eloquent\Collection;

class ListUsersAction
{
    public function __construct(
        private UserQuery $query
    ) {}

    /**
     * @param  array{search?: string|null, role?: string|null, sort_by?: string|null, sort_order?: string|null, organization_unit_id?: int|null, trashed?: string|null}  $filters
     */
    public function execute(User $user, array $filters = []): Collection
    {
        return $this->query->build($user, $filters)->get();
    }
}
