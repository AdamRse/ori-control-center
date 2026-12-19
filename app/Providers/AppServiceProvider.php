<?php

namespace App\Providers;

use App\Services\Designs\DesignCatalog;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(DesignCatalog::class, fn () => new DesignCatalog(resource_path('views/designs')));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
