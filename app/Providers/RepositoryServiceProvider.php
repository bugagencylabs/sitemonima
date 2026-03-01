<?php

namespace App\Providers;

use Domain\Monitoring\Domain\MaintenanceWindowRepository;
use Domain\Monitoring\Infrastructure\Eloquent\EloquentMaintenanceWindowRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Bind repository interfaces to Eloquent implementations
        $this->app->bind(MaintenanceWindowRepository::class, EloquentMaintenanceWindowRepository::class);
        
        // Additional repository bindings can be added here as they're implemented
        // $this->app->bind(MonitorRepository::class, EloquentMonitorRepository::class);
        // $this->app->bind(IncidentRepository::class, EloquentIncidentRepository::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
