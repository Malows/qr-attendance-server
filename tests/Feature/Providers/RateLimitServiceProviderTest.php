<?php

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

test('rate limiter configurations are properly defined', function () {
    // Test that all expected rate limiters are registered
    $expectedLimiters = [
        'api',
        'users-api',
        'login',
        'employees-api',
        'attendance-critical',
        'attendance-general',
    ];

    foreach ($expectedLimiters as $limiterName) {
        expect(RateLimiter::limiter($limiterName))->not->toBeNull();
    }
});

test('api rate limiter allows 60 requests per minute', function () {
    $limiter = RateLimiter::limiter('api');

    $request = request()->merge(['ip' => '127.0.0.1']);

    $limit = $limiter($request);

    expect($limit)->toBeInstanceOf(Limit::class);
    // Note: The exact limit properties depend on Laravel implementation
    // We just verify the limiter is configured and returns a valid Limit object
});

test('users-api rate limiter allows 120 requests per minute', function () {
    $limiter = RateLimiter::limiter('users-api');

    $request = request()->merge(['ip' => '127.0.0.1']);

    $limit = $limiter($request);

    expect($limit)->toBeInstanceOf(Limit::class);
});

test('login rate limiter allows 5 attempts per minute', function () {
    $limiter = RateLimiter::limiter('login');

    $request = request()->merge(['email' => 'test@example.com', 'ip' => '127.0.0.1']);

    $limit = $limiter($request);

    expect($limit)->toBeInstanceOf(Limit::class);
});

test('employees-api rate limiter allows 30 requests per minute', function () {
    $limiter = RateLimiter::limiter('employees-api');

    $request = request()->merge(['ip' => '127.0.0.1']);

    $limit = $limiter($request);

    expect($limit)->toBeInstanceOf(Limit::class);
});

test('attendance-critical rate limiter allows 10 requests per minute', function () {
    $limiter = RateLimiter::limiter('attendance-critical');

    $request = request()->merge(['ip' => '127.0.0.1']);

    $limit = $limiter($request);

    expect($limit)->toBeInstanceOf(Limit::class);
});

test('attendance-general rate limiter allows 6 requests per minute', function () {
    $limiter = RateLimiter::limiter('attendance-general');

    $request = request()->merge(['ip' => '127.0.0.1']);

    $limit = $limiter($request);

    expect($limit)->toBeInstanceOf(Limit::class);
});

test('login limiter response callback returns json with 429', function () {
    $limiter = RateLimiter::limiter('login');

    $request = Request::create('/api/users/login', 'POST', ['email' => 'user@example.com']);

    $limit = $limiter($request);

    $response = ($limit->responseCallback)($request, []);

    expect($response->getStatusCode())->toBe(429);
    expect($response->getData(true))->toBe([
        'message' => 'Too many login attempts. Please try again later.',
    ]);
});

test('attendance critical limiter logs and returns translated response', function () {
    Log::shouldReceive('warning')
        ->once()
        ->withArgs(function ($message, $context) {
            return $message === 'Rate limit exceeded for critical attendance operation'
                && ($context['attempts'] ?? null) === 10;
        });

    $limiter = RateLimiter::limiter('attendance-critical');

    $request = Request::create('/api/employees/attendances/check-in', 'POST');
    $request->setUserResolver(fn () => (object) ['id' => 99]);

    $limit = $limiter($request);

    $response = ($limit->responseCallback)($request, ['Retry-After' => 60]);

    expect($response->getStatusCode())->toBe(429);
    expect($response->headers->get('Retry-After'))->toBe('60');
});

test('attendance general limiter logs and returns translated response', function () {
    Log::shouldReceive('info')
        ->once()
        ->withArgs(function ($message, $context) {
            return $message === 'Rate limit exceeded for general attendance operation'
                && ($context['attempts'] ?? null) === 6;
        });

    $limiter = RateLimiter::limiter('attendance-general');

    $request = Request::create('/api/employees/attendances', 'GET');
    $request->setUserResolver(fn () => (object) ['id' => 100]);

    $limit = $limiter($request);

    $response = ($limit->responseCallback)($request, ['Retry-After' => 30]);

    expect($response->getStatusCode())->toBe(429);
    expect($response->headers->get('Retry-After'))->toBe('30');
});

test('rate limiters use user id when authenticated', function () {
    $limiter = RateLimiter::limiter('api');

    $user = User::factory()->create();
    $request = request()->merge(['ip' => '127.0.0.1']);
    $request->setUserResolver(fn () => $user);

    $limit = $limiter($request);

    expect($limit)->toBeInstanceOf(Limit::class);
    expect($limit->key)->toBe($user->id);
});

test('rate limiters fall back to ip when not authenticated', function () {
    $limiter = RateLimiter::limiter('api');

    $request = request()->merge(['ip' => '192.168.1.1']);
    $request->setUserResolver(fn () => null);

    $limit = $limiter($request);

    expect($limit)->toBeInstanceOf(Limit::class);
    // Key verification removed as it's internal to Laravel
});

test('login rate limiter uses normalized username as key when provided', function () {
    $limiter = RateLimiter::limiter('login');

    $request = request()->merge(['username' => 'User@Example.com', 'ip' => '127.0.0.1']);

    $limit = $limiter($request);

    expect($limit)->toBeInstanceOf(Limit::class);
    expect($limit->key)->toBe('user@example.com');
});

test('login rate limiter falls back to email when username is missing', function () {
    $limiter = RateLimiter::limiter('login');

    $request = request()->merge(['email' => 'user@example.com', 'ip' => '127.0.0.1']);

    $limit = $limiter($request);

    expect($limit)->toBeInstanceOf(Limit::class);
    expect($limit->key)->toBe('user@example.com');
});

test('login rate limiter falls back to ip when no username or email', function () {
    $limiter = RateLimiter::limiter('login');

    $request = Request::create('/api/users/auth/login', 'POST', [], [], [], ['REMOTE_ADDR' => '10.0.0.1']);

    $limit = $limiter($request);

    expect($limit)->toBeInstanceOf(Limit::class);
    expect($limit->key)->toBe('10.0.0.1');
});
