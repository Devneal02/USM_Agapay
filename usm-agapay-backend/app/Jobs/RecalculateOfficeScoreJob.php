<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RecalculateOfficeScoreJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public readonly int $officeId
    ) {}

    /**
     * Execute the job.
     */
    public function handle(\App\Domain\Report\Services\OfficeScoreService $officeScoreService): void
    {
        $officeScoreService->recalculate($this->officeId);
    }
}
