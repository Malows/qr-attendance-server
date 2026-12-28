<?php

namespace App\Providers;

use App\Models\Location;
use App\Observers\LocationObserver;
use App\Services\Auth\LoginTokenIssuer;
use App\Services\Auth\OAuthPasswordGrantClient;
use App\Services\Auth\TestingLoginTokenIssuer;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LoginTokenIssuer::class, fn (): LoginTokenIssuer => $this->app->environment('testing')
            ? new TestingLoginTokenIssuer
            : new OAuthPasswordGrantClient);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Configurar Passport tokens
        Passport::tokensExpireIn(now()->addDays(15));
        Passport::refreshTokensExpireIn(now()->addDays(30));
        Passport::personalAccessTokensExpireIn(now()->addMonths(6));

        // Register observers
        Location::observe(LocationObserver::class);
    }
}
