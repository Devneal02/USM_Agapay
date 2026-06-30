<?php

namespace App\Infrastructure\Database;

use Illuminate\Support\ServiceProvider;

/**
 * SqlServerServiceProvider
 *
 * Handles SQL Server (MSSQL) database infrastructure bindings.
 * Register repository-to-implementation bindings here once domain
 * repositories are defined.
 */
class SqlServerServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Example: bind repository interfaces to sqlsrv-backed implementations
        // $this->app->bind(
        //     \App\Domain\Auth\Repositories\UserRepositoryInterface::class,
        //     \App\Infrastructure\Database\Repositories\SqlServerUserRepository::class,
        // );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
