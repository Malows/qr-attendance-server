<?php

namespace App\Services\Concerns;

use App\Domain\OrganizationUnits\OrganizationUnitQueryScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait AppliesOrganizationUnitFilters
{
    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<TModel>
     */
    protected function applyOrganizationVisibility(Builder $query, User $user, array $filters): Builder
    {
        return app(OrganizationUnitQueryScope::class)->applyVisibility(
            $query,
            $user,
            $this->filterOrganizationUnitId($filters)
        );
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    protected function applyTrashedFilter(Builder $query, User $user, ?string $trashed): Builder
    {
        return app(OrganizationUnitQueryScope::class)->applyTrashedFilter($query, $user, $trashed);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    protected function filterOrganizationUnitId(array $filters): ?string
    {
        if (empty($filters['organization_unit_id'])) {
            return null;
        }

        return (string) $filters['organization_unit_id'];
    }
}
