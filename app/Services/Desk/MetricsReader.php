<?php

namespace App\Services\Desk;

use App\Enums\VisitType;
use App\Models\Booking;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class MetricsReader
{
    public function forRange(CarbonInterface|string $from, CarbonInterface|string $to, ?int $clinicId): DashboardMetrics
    {
        $start = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($to)->startOfDay();
        $today = today();
        $tomorrow = today()->addDay();

        $scoped = Booking::query()->when(
            $clinicId !== null,
            fn ($query) => $query->where('clinic_id', $clinicId),
            fn ($query) => $query->whereRaw('1 = 0'),
        );

        $range = (clone $scoped)->whereBetween('booking_date', [$start->toDateString(), $end->toDateString()]);

        $byType = [];

        foreach (VisitType::cases() as $type) {
            $byType[$type->value] = (clone $range)->where('visit_type', $type->value)->count();
        }

        $bySource = (clone $range)
            ->selectRaw('source, COUNT(*) as total')
            ->groupBy('source')
            ->pluck('total', 'source')
            ->map(fn ($total): int => (int) $total)
            ->all();

        return new DashboardMetrics(
            today: (clone $scoped)->whereDate('booking_date', $today)->count(),
            tomorrow: (clone $scoped)->whereDate('booking_date', $tomorrow)->count(),
            rangeTotal: (clone $range)->count(),
            byType: $byType,
            bySource: $bySource,
        );
    }
}
