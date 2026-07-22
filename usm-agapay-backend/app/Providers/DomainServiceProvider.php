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
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        //
    }
}
