<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * DomainServiceProvider
 *
 * Registers domain-layer service bindings (interfaces → implementations).
 * Add repository and service bindings here as each domain is developed.
 *
 * Example binding pattern:
 *   $this->app->bind(
 *       \App\Domain\Ticket\Repositories\TicketRepositoryInterface::class,
 *       \App\Infrastructure\Database\Repositories\SqlServerTicketRepository::class,
 *   );
 */
class DomainServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Auth domain
        // $this->app->bind(...);

        // Ticket domain
        // $this->app->bind(...);

        // Office domain
        // $this->app->bind(...);

        // Service domain
        // $this->app->bind(...);

        // ARTA domain
        // $this->app->bind(...);

        // Evaluation domain
        // $this->app->bind(...);

        // Notification domain
        // $this->app->bind(...);

        // Report domain
        // $this->app->bind(...);

        // Audit domain
        // $this->app->bind(...);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
