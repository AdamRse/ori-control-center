<?php

namespace App\Providers;

use App\Services\Designs\DesignCatalog;
use App\Services\Metrics\VictoriaMetricsClient;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(DesignCatalog::class, fn () => new DesignCatalog(resource_path('views/designs')));
        $this->app->singleton(VictoriaMetricsClient::class, fn () => new VictoriaMetricsClient(
            config('occ.metrics.url'),
            (float) config('occ.metrics.timeout'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
