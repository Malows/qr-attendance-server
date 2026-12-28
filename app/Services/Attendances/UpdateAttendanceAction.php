<?php

namespace App\Services\Attendances;

use App\DTOs\Attendances\UpdateAttendanceData;
use App\Models\Attendance;
use App\Models\User;
use App\Services\Audit\ActivityCauser;
use Illuminate\Auth\Access\AuthorizationException;

class UpdateAttendanceAction
{
    public function __construct(
        private ActivityCauser $activityCauser
    ) {}

    public function execute(User $actor, Attendance $attendance, UpdateAttendanceData $data): Attendance
    {
        if (! $actor->can('update', $attendance)) {
            throw new AuthorizationException;
        }

        $updated = $this->activityCauser->execute(
            $actor,
            function () use ($attendance, $data): Attendance {
                $attendance->update($data->toArray());

                return $attendance;
            }
        );

        return $updated->load(['employee', 'location']);
    }
}
