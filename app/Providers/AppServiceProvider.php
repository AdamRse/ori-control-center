<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Designs\DesignCatalog;
use App\Services\Metrics\VictoriaMetricsClient;
use Illuminate\Support\Facades\Gate;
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
        // Host actions (systemd units, reboot/poweroff): the single account. Kept as a gate so it can be restricted later.
        Gate::define('manage-host', fn (User $user) => true);
    }
}
