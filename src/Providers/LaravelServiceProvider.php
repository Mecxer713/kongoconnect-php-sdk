<?php

namespace KongoConnect\Sdk\Providers;

use Illuminate\Support\ServiceProvider;
use KongoConnect\Sdk\Facades\KongoConnect;

class LaravelServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../../config/kongoconnect.php' => config_path('kongoconnect.php'),
        ], 'kongoconnect-config');
    }

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../../config/kongoconnect.php', 'kongoconnect'
        );

        $this->app->singleton('kongoconnect', function ($app) {
            $licenseKey = config('kongoconnect.license_key');
            $baseUrl = config('kongoconnect.base_url');
            
            KongoConnect::init($licenseKey, $baseUrl);
            return KongoConnect::getClient();
        });
    }
}
