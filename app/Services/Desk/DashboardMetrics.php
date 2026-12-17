<?php

namespace App\Services\Desk;

readonly class DashboardMetrics
{
    /**
     * @param  array<string, int>  $byType
     * @param  array<string, int>  $bySource
     */
    public function __construct(
        public int $today,
        public int $tomorrow,
        public int $rangeTotal,
        public array $byType,
        public array $bySource,
    ) {}
}
