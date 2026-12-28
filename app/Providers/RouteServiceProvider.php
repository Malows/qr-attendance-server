<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        $this->routes(function () {
            $this->apiRoutes();
            $this->usersApiRoutes();
            $this->employeesApiRoutes();
        });
    }

    protected function apiRoutes(): void
    {
        Route::middleware('api')
            ->prefix('api')
            ->group(base_path('routes/api.php'));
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
