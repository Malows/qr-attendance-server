<?php

namespace App\Services\Attendances;

use App\DTOs\Attendances\UpdateAttendanceData;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Activitylog\Support\CauserResolver;

class UpdateAttendanceAction
{
    public function execute(User $actor, Attendance $attendance, UpdateAttendanceData $data): Attendance
    {
        if (! $actor->can('update', $attendance)) {
            throw new AuthorizationException;
        }

        $updated = app(CauserResolver::class)->withCauser(
            $actor,
            function () use ($attendance, $data): Attendance {
                $attendance->update($data->toArray());

                return $attendance;
            }
        );

        return $updated->load(['employee', 'location']);
    }
}
