<?php

namespace App\Exceptions\Attendances;

use App\Models\Attendance;
use RuntimeException;

class AlreadyCheckedInException extends RuntimeException
{
    public function __construct(
        private ?Attendance $openAttendance = null,
        string $message = ''
    ) {
        parent::__construct($message ?: __('messages.attendance.already_checked_in'));
    }

    public function getOpenAttendance(): ?Attendance
    {
        return $this->openAttendance;
    }
}
