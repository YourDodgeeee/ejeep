<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\ExpoNotificationService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ExpoNotificationService::class, function ($app) {
            return new ExpoNotificationService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
