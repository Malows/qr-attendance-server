<?php

namespace App\Models\Concerns;

use App\Domain\OrganizationUnits\OrganizationUnitQueryScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

trait VisibleToUser
{
    public function scopeVisible(Builder $query, User $user, ?string $organizationUnitId = null): Builder
    {
        return app(OrganizationUnitQueryScope::class)
            ->applyVisibility($query, $user, $organizationUnitId);
    }
}
