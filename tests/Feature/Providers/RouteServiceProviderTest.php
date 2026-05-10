<?php

use Illuminate\Support\Facades\Route;

test('route service provider registers api routes', function () {
    // Test that routes are registered
    $routes = Route::getRoutes();

    // Check if users routes are registered
    $userRoutes = collect($routes)->filter(function ($route) {
        return str_starts_with($route->getName(), 'users.');
    });

    expect($userRoutes)->not->toBeEmpty();
});

test('route service provider registers employees routes', function () {
    // Test that routes are registered
    $routes = Route::getRoutes();

    // Check if employees routes are registered
    $employeeRoutes = collect($routes)->filter(function ($route) {
        return str_starts_with($route->getName(), 'employees.');
    });

    expect($employeeRoutes)->not->toBeEmpty();
});

test('api routes have correct prefix', function () {
    $routes = Route::getRoutes();

    $apiRoutes = collect($routes)->filter(function ($route) {
        return str_starts_with($route->uri(), 'api/');
    });

    expect($apiRoutes)->not->toBeEmpty();
});

test('users api routes have correct prefix and name', function () {
    $routes = Route::getRoutes();

    $usersRoutes = collect($routes)->filter(function ($route) {
        return str_starts_with($route->uri(), 'api/users/') &&
               str_starts_with($route->getName(), 'users.');
    });

    expect($usersRoutes)->not->toBeEmpty();
});

test('employees api routes have correct prefix and name', function () {
    $routes = Route::getRoutes();

    $employeesRoutes = collect($routes)->filter(function ($route) {
        return str_starts_with($route->uri(), 'api/employees/') &&
               str_starts_with($route->getName(), 'employees.');
    });

    expect($employeesRoutes)->not->toBeEmpty();
});

test('home constant is defined', function () {
    expect(\App\Providers\RouteServiceProvider::HOME)->toBe('/home');
});

test('route service provider has correct middleware for api routes', function () {
    $routes = Route::getRoutes();

    $apiRoutes = collect($routes)->filter(function ($route) {
        return in_array('api', $route->middleware());
    });

    expect($apiRoutes)->not->toBeEmpty();
});
