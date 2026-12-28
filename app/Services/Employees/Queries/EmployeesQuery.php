<?php

namespace App\Services\Employees\Queries;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class EmployeesQuery
{
    /**
     * @param  array{search?: string|null, is_active?: bool|int|string|null, organization_unit_id?: int|null, trashed?: string|null}  $filters
     * @return Builder<Employee>
     */
    public function build(User $user, array $filters = []): Builder
    {
        $query = Employee::query()
            ->visible($user, isset($filters['organization_unit_id']) ? (int) $filters['organization_unit_id'] : null)
            ->with(['locations']);

        if ($user->isAdministrator() && ! empty($filters['trashed'])) {
            if ($filters['trashed'] === 'only') {
                $query->onlyTrashed();
            } elseif ($filters['trashed'] === 'with') {
                $query->withTrashed();
            }
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $query) use ($search): void {
                $query->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%");
            });
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        return $query;
    }
}
