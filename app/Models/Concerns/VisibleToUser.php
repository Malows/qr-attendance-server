<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

trait VisibleToUser
{
    public function scopeVisible(Builder $query, User $user, ?int $organizationUnitId = null): Builder
    {
        if ($user->isAdministrator()) {
            if ($organizationUnitId !== null) {
                return $query->where($this->qualifyColumn('organization_unit_id'), $organizationUnitId);
            }

            return $query;
        }

        if (($user->isManager() || $user->isSupervisor()) && $user->organization_unit_id !== null) {
            return $query->where(
                $this->qualifyColumn('organization_unit_id'),
                $user->organization_unit_id
            );
        }

        return $query->whereRaw('1 = 0');
    }
}
