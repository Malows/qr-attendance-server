<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

trait VisibleToUser
{
    public function scopeVisible(Builder $query, User $user): Builder
    {
        if ($user->isAdministrator()) {
            return $query;
        }

        if ($user->isManager()) {
            return $this->applyManagerVisibility($query, $user);
        }

        return $query->whereRaw('1 = 0');
    }

    protected function applyManagerVisibility(Builder $query, User $user): Builder
    {
        return $query->where($this->qualifyColumn('user_id'), $user->id);
    }
}
