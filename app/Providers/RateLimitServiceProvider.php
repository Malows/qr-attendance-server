<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class RateLimitServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->configureUserRateLimiting();
        $this->configureEmployeesRateLimiting();
    }

    /**
     * Configure the rate limiters for the application.
     */
    protected function configureUserRateLimiting(): void
    {
        // General API rate limiting
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Users API rate limiting (more permissive for admins)
        RateLimiter::for('users-api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });

        // Login rate limiting (prevent brute force)
        RateLimiter::for('login', function (Request $request) {
            $identifier = $request->input('username') ?? $request->input('email');
            $key = is_string($identifier) && trim($identifier) !== ''
                ? Str::lower(trim($identifier))
                : $request->ip();

            return Limit::perMinute(5)->by($key)->response(function () {
                return response()->json([
                    'message' => 'Too many login attempts. Please try again later.',
                ], 429);
            });
        });
    }

    /**
     * Configure the rate limiters for the application.
     */
    protected function configureEmployeesRateLimiting(): void
    {
        // Employees API rate limiting (stricter for mobile clients)
        RateLimiter::for('employees-api', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });

        // Check-in/check-out rate limiting
        RateLimiter::for('attendance-critical', function (Request $request) {
            return Limit::perMinute(10)
                ->by($request->user()?->id ?: $request->ip())
                ->response(function (Request $request, array $headers) {
                    Log::warning('Rate limit exceeded for critical attendance operation', [
                        'user_id' => $request->user()?->id,
                        'ip' => $request->ip(),
                        'endpoint' => $request->path(),
                        'attempts' => 10,
                    ]);

                    return response(__('messages.rate_limit.attendance_critical_exceeded'), 429, $headers);
                });
        });

        // General attendance operations rate limiting
        RateLimiter::for('attendance-general', function (Request $request) {
            return Limit::perMinute(6)
                ->by($request->user()?->id ?: $request->ip())
                ->response(function (Request $request, array $headers) {
                    Log::info('Rate limit exceeded for general attendance operation', [
                        'user_id' => $request->user()?->id,
                        'ip' => $request->ip(),
                        'endpoint' => $request->path(),
                        'attempts' => 6,
                    ]);

                    return response(__('messages.rate_limit.attendance_general_exceeded'), 429, $headers);
                });
        });
    }
}
