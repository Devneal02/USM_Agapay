<?php

namespace App\Infrastructure\Queue;

use Illuminate\Support\ServiceProvider;

/**
 * QueueServiceProvider
 *
 * Handles queue infrastructure configuration and bindings.
 * Currently using the `database` queue driver.
 *
 * To switch to Redis in the future:
 *   1. Set QUEUE_CONNECTION=redis in .env
 *   2. Uncomment Redis vars in .env
 *   3. Ensure Redis is running on the configured host/port
 */
class QueueServiceProvider extends ServiceProvider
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
        // Register queue event listeners here as needed:
        // Queue::before(function (JobProcessing $event) { ... });
        // Queue::failing(function (JobFailed $event) { ... });
    }
}
