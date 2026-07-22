<?php

namespace App\Console\Commands;

use App\Domain\Flag\Services\CancellationFlagService;
use Illuminate\Console\Command;

class RecalculateCancellationFlags extends Command
{
    protected $signature = 'cancellation-flags:recalculate';

    protected $description = 'Recalculate cancellation flag status for all offices and staff members';

    public function handle(CancellationFlagService $service): int
    {
        $this->info('Recalculating cancellation flags...');

        $service->calculateAll();

        $this->info('Cancellation flags recalculated successfully.');

        return self::SUCCESS;
    }
}
