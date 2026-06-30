<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Throwable;

class AppSetupCommand extends Command
{
    protected $signature = 'app:setup';

    protected $description = 'Run initial application setup (migrate, seed, cache)';

    public function handle(): int
    {
        $steps = [
            'Generating application key' => fn () => $this->callSilent('key:generate'),
            'Running migrations' => fn () => $this->call('migrate', ['--force' => true]),
            'Seeding database' => fn () => $this->call('db:seed', ['--force' => true]),
            'Caching config' => fn () => $this->callSilent('config:cache'),
            'Caching routes' => fn () => $this->callSilent('route:cache'),
            'Caching events' => fn () => $this->callSilent('event:cache'),
        ];

        foreach ($steps as $label => $step) {
            $this->info("→ {$label}...");
            try {
                $exit = $step();
                if ($exit !== 0) {
                    $this->warn("  {$label}: completed with warnings");
                } else {
                    $this->info("  [OK] {$label}");
                }
            } catch (Throwable $e) {
                $this->error("  [FAIL] {$label}: {$e->getMessage()}");
                return self::FAILURE;
            }
        }

        $this->info('Application setup complete.');
        return self::SUCCESS;
    }
}
