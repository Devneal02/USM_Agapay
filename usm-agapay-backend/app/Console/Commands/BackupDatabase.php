<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class BackupDatabase extends Command
{
    /**
     * @var string
     */
    protected $signature = 'backup:db
                            {--output=/backups/db : Host directory where the .bak file is written}
                            {--script= : Override path to the db-backup.sh script}';

    /**
     * @var string
     */
    protected $description = 'Run the SQL Server full database backup script (V6 §19.3).';

    public function handle(): int
    {
        $script = $this->option('script') ?: $this->resolveDefaultScriptPath();
        $output = (string) $this->option('output');

        if (! is_file($script) || ! is_executable($script)) {
            $this->error("Backup script not found or not executable: {$script}");

            return self::FAILURE;
        }

        if (! is_dir($output)) {
            if (! @mkdir($output, 0755, true) && ! is_dir($output)) {
                $this->error("Cannot create output directory: {$output}");

                return self::FAILURE;
            }
        }

        $this->info("Running db-backup.sh -> {$output}");

        $process = new Process([$script, $output], dirname($script));
        $process->setTimeout(600);
        $process->run(function (string $type, string $buffer): void {
            $this->output->write($buffer);
        });

        if (! $process->isSuccessful()) {
            $this->error('db-backup.sh failed with exit code '.$process->getExitCode());

            return self::FAILURE;
        }

        $this->info('Database backup completed successfully.');

        return self::SUCCESS;
    }

    /**
     * Locate the script relative to the repo root. The deploy submodule
     * sits beside the backend submodule, so we look up one level.
     */
    private function resolveDefaultScriptPath(): string
    {
        $candidates = [
            base_path('../deploy/backups/db-backup.sh'),
            base_path('../usm-agapay-deploy/backups/db-backup.sh'),
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return (string) (realpath($candidates[0]) ?: $candidates[0]);
    }
}
