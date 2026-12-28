<?php

namespace App\Services\Employees;

use App\Models\User;
use App\Services\Employees\Queries\EmployeesQuery;
use Illuminate\Database\Eloquent\Collection;

class ListEmployeesAction
{
    public function __construct(
        private EmployeesQuery $query
    ) {}

    /**
     * @param  array{search?: string|null, is_active?: bool|int|string|null, organization_unit_id?: int|null, trashed?: string|null}  $filters
     */
    public function execute(User $user, array $filters = []): Collection
    {
        return $this->query->build($user, $filters)->get();
    }
}
