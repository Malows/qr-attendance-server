<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        $this->routes(function () {
            $this->apiRoutes();
            $this->usersApiRoutes();
            $this->employeesApiRoutes();
            // $this->webRoutes();
            // $this->settingsRoutes();
        });
    }


    protected function apiRoutes(): void
    {
        Route::middleware('api')
            ->prefix('api')
            ->group(base_path('routes/api.php'));
    }

    protected function webRoutes(): void
    {
        Route::middleware('web')
            ->group(base_path('routes/web.php'));
    }

    protected function settingsRoutes(): void
    {
        if (file_exists(base_path('routes/settings.php'))) {
            Route::middleware(['api', 'auth:api'])
                ->prefix('api/settings')
                ->name('settings.')
                ->group(base_path('routes/settings.php'));
        }
    }

    protected function usersApiRoutes(): void
    {
        Route::middleware('api')
            ->prefix('api/users')
            ->name('users.')
            ->group(base_path('routes/users.php'));
    }

    protected function employeesApiRoutes(): void
    {
        Route::middleware('api')
            ->prefix('api/employees')
            ->name('employees.')
            ->group(base_path('routes/employees.php'));
    }
}
