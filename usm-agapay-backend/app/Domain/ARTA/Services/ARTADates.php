<?php

namespace App\Domain\ARTA\Services;

use Carbon\CarbonImmutable;

class ARTADates
{
    public function __construct(
        public readonly CarbonImmutable $due_date,
        public readonly CarbonImmutable $warning_date,
        public readonly CarbonImmutable $breach_date,
    ) {}
}
