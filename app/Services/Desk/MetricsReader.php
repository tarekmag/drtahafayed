<?php

namespace App\Services\Desk;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Clinic;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class MetricsReader
{
    public function forRange(CarbonInterface|string $from, CarbonInterface|string $to): DashboardMetrics
    {
        $start = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($to)->startOfDay();
        $today = today();
        $tomorrow = today()->addDay();

        $range = Booking::query()->whereBetween('booking_date', [$start->toDateString(), $end->toDateString()]);

        $byClinic = Clinic::query()
            ->where('is_active', true)
            ->orderBy('sort')
            ->get()
            ->map(fn (Clinic $clinic): array => [
                'name' => $clinic->localizedName('ar'),
                'total' => (clone $range)->where('clinic_id', $clinic->id)->count(),
            ])
            ->all();

        $bySource = (clone $range)
            ->selectRaw('source, COUNT(*) as total')
            ->groupBy('source')
            ->pluck('total', 'source')
            ->map(fn ($total): int => (int) $total)
            ->all();

        return new DashboardMetrics(
            today: Booking::query()->whereDate('booking_date', $today)->count(),
            tomorrow: Booking::query()->whereDate('booking_date', $tomorrow)->count(),
            rangeTotal: (clone $range)->count(),
            confirmed: (clone $range)->where('status', BookingStatus::Confirmed)->count(),
            cancelled: (clone $range)->where('status', BookingStatus::Cancelled)->count(),
            unconfirmed: (clone $range)->where('status', BookingStatus::New)->count(),
            byClinic: $byClinic,
            bySource: $bySource,
        );
    }
}
