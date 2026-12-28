<?php

namespace App\Exceptions\Attendances;

use RuntimeException;

class NoOpenAttendanceException extends RuntimeException
{
    public function __construct(string $message = '')
    {
        parent::__construct($message ?: __('messages.attendance.no_open_attendance'));
    }
}
