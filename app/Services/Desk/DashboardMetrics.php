<?php

namespace App\Services\Desk;

readonly class DashboardMetrics
{
    /**
     * @param  list<array{name: string, total: int}>  $byClinic
     * @param  array<string, int>  $bySource
     */
    public function __construct(
        public int $today,
        public int $tomorrow,
        public int $rangeTotal,
        public int $confirmed,
        public int $cancelled,
        public int $unconfirmed,
        public array $byClinic,
        public array $bySource,
    ) {}
}
