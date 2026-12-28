<?php

use App\Http\Middleware\HandleAppearance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

test('handle appearance middleware shares appearance cookie with views', function () {
    $middleware = new HandleAppearance;
    $request = Request::create('/test', 'GET');

    // Test with cookie set
    $request->cookies->set('appearance', 'dark');

    $response = $middleware->handle($request, function ($req) {
        return response('OK');
    });

    expect(View::shared('appearance'))->toBe('dark');
});

test('handle appearance middleware defaults to system when no cookie', function () {
    $middleware = new HandleAppearance;
    $request = Request::create('/test', 'GET');

    $response = $middleware->handle($request, function ($req) {
        return response('OK');
    });

    expect(View::shared('appearance'))->toBe('system');
});
