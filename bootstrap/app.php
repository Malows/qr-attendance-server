<?php

use App\Exceptions\Attendances\AlreadyCheckedInException;
use App\Exceptions\Attendances\NoOpenAttendanceException;
use App\Exceptions\Auth\AuthenticatableNotPersistableException;
use App\Exceptions\Auth\TokenCreationNotSupportedException;
use App\Exceptions\Locations\QrCodeNotFoundException;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Http\Middleware\HandleCors;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Exceptions\RoleDoesNotExist;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(health: '/up')
    ->withMiddleware(function (Middleware $middleware) {
        // Handle CORS first (before other middleware)
        $middleware->prepend(HandleCors::class);

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
        ]);

        // Apply SetLocale to API routes
        $middleware->api(append: [
            SetLocale::class,
        ]);

        // Spatie Permission middleware aliases
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (AlreadyCheckedInException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'error' => $exception->getMessage(),
                'attendance' => $exception->getOpenAttendance(),
            ], 422);
        });

        $exceptions->render(function (NoOpenAttendanceException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'error' => $exception->getMessage(),
            ], 422);
        });

        $exceptions->render(function (RoleDoesNotExist $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'error' => $exception->getMessage(),
            ], 422);
        });

        $exceptions->render(function (PermissionDoesNotExist $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'error' => $exception->getMessage(),
            ], 422);
        });

        $exceptions->render(function (TokenCreationNotSupportedException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'error' => $exception->getMessage(),
            ], 422);
        });

        $exceptions->render(function (AuthenticatableNotPersistableException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'error' => $exception->getMessage(),
            ], 422);
        });

        $exceptions->render(function (QrCodeNotFoundException $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'error' => $exception->getMessage(),
            ], 404);
        });
    })->create();
