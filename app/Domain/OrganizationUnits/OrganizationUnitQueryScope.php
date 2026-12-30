<?php

namespace App\Domain\OrganizationUnits;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class OrganizationUnitQueryScope
{
    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function applyVisibility(Builder $query, User $user, ?string $organizationUnitId = null): Builder
    {
        $column = $query->getModel()->qualifyColumn('organization_unit_id');

        if ($user->isAdministrator()) {
            return $organizationUnitId !== null
                ? $query->where($column, $organizationUnitId)
                : $query;
        }

        if (($user->isManager() || $user->isSupervisor()) && $user->organization_unit_id !== null) {
            return $query->where($column, $user->organization_unit_id);
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function applyTrashedFilter(Builder $query, User $user, ?string $trashed): Builder
    {
        if (! $user->isAdministrator() || empty($trashed)) {
            return $query;
        }

        if ($trashed === 'only') {
            return $query
                ->withoutGlobalScope(SoftDeletingScope::class)
                ->whereNotNull($query->getModel()->qualifyColumn('deleted_at'));
        }

        if ($trashed === 'with') {
            return $query->withoutGlobalScope(SoftDeletingScope::class);
        }

        return $query;
    }
}
