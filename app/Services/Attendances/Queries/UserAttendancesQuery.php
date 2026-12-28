<?php

namespace App\Services\Attendances\Queries;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class UserAttendancesQuery
{
    /**
     * @param  array{employee_id?:int, location_id?:int, start_date?:string, end_date?:string, organization_unit_id?:int|null, trashed?:string|null}  $filters
     */
    public function build(User $user, array $filters = []): Builder
    {
        $query = Attendance::query()
            ->visible($user, isset($filters['organization_unit_id']) ? (int) $filters['organization_unit_id'] : null);

        if ($user->isAdministrator() && ! empty($filters['trashed'])) {
            if ($filters['trashed'] === 'only') {
                $query->whereRaw('1 = 0');
            }
        }

        if (! empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }

        if (! empty($filters['location_id'])) {
            $query->where('location_id', $filters['location_id']);
        }

        if (! empty($filters['start_date'])) {
            $query->whereDate('check_in', '>=', $filters['start_date']);
        }

        if (! empty($filters['end_date'])) {
            $query->whereDate('check_in', '<=', $filters['end_date']);
        }

        return $query;
    }
}
