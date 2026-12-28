<?php

namespace App\Services\Users\Queries;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class UserQuery
{
    /**
     * @param  array{search?: string|null, role?: string|null, sort_by?: string|null, sort_order?: string|null, organization_unit_id?: int|null, trashed?: string|null}  $filters
     * @return Builder<User>
     */
    public function build(User $user, array $filters = []): Builder
    {
        $query = User::query()
            ->visible($user, isset($filters['organization_unit_id']) ? (int) $filters['organization_unit_id'] : null)
            ->with(['roles:id,name']);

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
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['role'])) {
            $query->role($filters['role']);
        }

        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortOrder = $filters['sort_order'] ?? 'desc';
        $query->orderBy($sortBy, $sortOrder);

        return $query;
    }
}
