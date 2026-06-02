<?php

use App\Providers\RouteServiceProvider;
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

test('route service provider can register web and settings routes', function () {
    $provider = new class(app()) extends RouteServiceProvider
    {
        public function registerWebRoutes(): void
        {
            $this->webRoutes();
        }

        public function registerSettingsRoutes(): void
        {
            $this->settingsRoutes();
        }
    };

    $settingsPath = base_path('routes/settings.php');
    $webPath = base_path('routes/web.php');
    $settingsWasPresent = file_exists($settingsPath);
    $webWasPresent = file_exists($webPath);
    $settingsBackup = null;
    $webBackup = null;

    if ($settingsWasPresent) {
        $settingsBackup = file_get_contents($settingsPath);
    }

    if ($webWasPresent) {
        $webBackup = file_get_contents($webPath);
    }

    @unlink($settingsPath);

    $provider->registerSettingsRoutes();

    file_put_contents($settingsPath, "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::get('status', fn () => 'ok')->name('status');\n");

    file_put_contents($webPath, "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::get('/web-status', fn () => 'ok');\n");

    $provider->registerSettingsRoutes();
    $provider->registerWebRoutes();

    $routes = Route::getRoutes();
    $settingsRoutes = collect($routes)->filter(function ($route) {
        return str_starts_with($route->uri(), 'api/settings')
            && str_starts_with($route->getName(), 'settings.');
    });

    expect($settingsRoutes)->not->toBeEmpty();

    if ($settingsWasPresent) {
        file_put_contents($settingsPath, $settingsBackup);
    } else {
        @unlink($settingsPath);
    }

    if ($webWasPresent) {
        file_put_contents($webPath, $webBackup);
    } else {
        @unlink($webPath);
    }
});
