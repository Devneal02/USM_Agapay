<?php

namespace App\Infrastructure\Storage;

use Illuminate\Support\ServiceProvider;

/**
 * StorageServiceProvider
 *
 * Handles file storage infrastructure configuration and bindings.
 * Register custom disk drivers or storage adapters here.
 */
class StorageServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Example: Register a custom storage driver
        // Storage::extend('custom', function ($app, $config) {
        //     return new CustomFilesystemAdapter($config);
        // });
    }
}
