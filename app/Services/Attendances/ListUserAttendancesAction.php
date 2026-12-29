<?php

namespace App\Services\Attendances;

use App\Models\User;
use App\Services\Attendances\Queries\UserAttendancesQuery;
use Illuminate\Database\Eloquent\Collection;

class ListUserAttendancesAction
{
    public function __construct(
        private UserAttendancesQuery $query
    ) {}

    /**
     * @param  array{employee_id?:int, location_id?:int, start_date?:string, end_date?:string, organization_unit_id?:int|null, trashed?:string|null}  $filters
     */
    public function execute(User $user, array $filters = []): Collection
    {
        $query = $this->query->build($user, $filters);

        return $query->with(['employee', 'location'])
            ->orderBy('check_in', 'desc')
            ->get();
    }
}
