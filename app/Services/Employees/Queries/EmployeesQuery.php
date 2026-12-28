<?php

namespace App\Services\Employees\Queries;

use App\Models\Employee;
use App\Models\User;
use App\Services\Concerns\AppliesOrganizationUnitFilters;
use Illuminate\Database\Eloquent\Builder;

class EmployeesQuery
{
    use AppliesOrganizationUnitFilters;

    /**
     * @param  array{search?: string|null, is_active?: bool|int|string|null, organization_unit_id?: int|null, trashed?: string|null}  $filters
     * @return Builder<Employee>
     */
    public function build(User $user, array $filters = []): Builder
    {
        $query = $this->applyOrganizationVisibility(Employee::query(), $user, $filters)
            ->with(['locations']);
        $query = $this->applyTrashedFilter($query, $user, $filters['trashed'] ?? null);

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
