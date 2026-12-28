<?php

namespace App\Services\Attendances\Queries;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class UserAttendancesQuery
{
    /**
     * @param  array{employee_id?:int, location_id?:int, start_date?:string, end_date?:string}  $filters
     */
    public function build(User $user, array $filters = []): Builder
    {
        $query = Attendance::query()
            ->whereHas('employee', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            });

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
