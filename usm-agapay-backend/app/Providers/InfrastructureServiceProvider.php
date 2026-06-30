<?php

namespace App\Providers;

use App\Infrastructure\Database\SqlServerServiceProvider;
use App\Infrastructure\Queue\QueueServiceProvider;
use App\Infrastructure\Storage\StorageServiceProvider;
use Illuminate\Support\ServiceProvider;

/**
 * InfrastructureServiceProvider
 *
 * Aggregates and registers all infrastructure-layer service providers:
 * database adapters, queue bindings, and storage drivers.
 */
class InfrastructureServiceProvider extends ServiceProvider
{
    /**
     * All infrastructure sub-providers to register.
     *
     * @var array<class-string<ServiceProvider>>
     */
    protected array $providers = [
        SqlServerServiceProvider::class,
        QueueServiceProvider::class,
        StorageServiceProvider::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        foreach ($this->providers as $provider) {
            $this->app->register($provider);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
