<?php

namespace App\Exceptions;

use App\Exceptions\Attendances\AlreadyCheckedInException;
use App\Exceptions\Attendances\NoOpenAttendanceException;
use App\Exceptions\Auth\AuthenticatableNotPersistableException;
use App\Exceptions\Auth\TokenCreationNotSupportedException;
use App\Exceptions\Locations\QrCodeNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Exceptions\RoleDoesNotExist;
use Throwable;

class ApiExceptionRenderer
{
    public function render(Throwable $exception, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null;
        }

        $status = match (true) {
            $exception instanceof AlreadyCheckedInException,
            $exception instanceof NoOpenAttendanceException,
            $exception instanceof RoleDoesNotExist,
            $exception instanceof PermissionDoesNotExist,
            $exception instanceof TokenCreationNotSupportedException,
            $exception instanceof AuthenticatableNotPersistableException => 422,
            $exception instanceof QrCodeNotFoundException => 404,
            default => null,
        };

        if ($status === null) {
            return null;
        }

        $payload = ['error' => $exception->getMessage()];

        if ($exception instanceof AlreadyCheckedInException) {
            $payload['attendance'] = $exception->getOpenAttendance();
        }

        return response()->json($payload, $status);
    }
}
