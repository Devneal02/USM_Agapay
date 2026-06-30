<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AppHealthCheck extends Command
{
    protected $signature = 'app:health-check';

    protected $description = 'Check application health (database, storage, cache)';

    public function handle(): int
    {
        $healthy = true;

        $this->info('Running health checks...');

        if (!$this->checkDatabase()) {
            $healthy = false;
        }

        if (!$this->checkStorage()) {
            $healthy = false;
        }

        if (!$this->checkConfigCache()) {
            $healthy = false;
        }

        if ($healthy) {
            $this->info('All checks passed.');
            return self::SUCCESS;
        }

        $this->error('One or more health checks failed.');
        return self::FAILURE;
    }

    private function checkDatabase(): bool
    {
        try {
            DB::connection()->getPdo();
            DB::select('SELECT 1');
            $this->info('  [OK] Database connection');
            return true;
        } catch (Throwable $e) {
            $this->error('  [FAIL] Database: ' . $e->getMessage());
            Log::warning('health: database check failed', ['error' => $e->getMessage()]);
            return false;
        }
    }

    private function checkStorage(): bool
    {
        try {
            $disk = Storage::disk();
            $probe = '_health_probe_' . uniqid('', true);
            $disk->put($probe, 'ok');
            $contents = $disk->get($probe);
            $disk->delete($probe);

            if ($contents !== 'ok') {
                $this->error('  [FAIL] Storage: readback mismatch');
                return false;
            }

            $this->info('  [OK] Storage (read/write)');
            return true;
        } catch (Throwable $e) {
            $this->error('  [FAIL] Storage: ' . $e->getMessage());
            Log::warning('health: storage check failed', ['error' => $e->getMessage()]);
            return false;
        }
    }

    private function checkConfigCache(): bool
    {
        $cached = app()->configurationIsCached();
        $this->info('  [OK] Config cache: ' . ($cached ? 'cached' : 'not cached'));
        return true;
    }
}
