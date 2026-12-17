<?php

namespace App\Exports\Desk;

use App\Models\Booking;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class BookingsExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(
        private readonly ?string $from,
        private readonly ?string $to,
        private readonly ?int $clinicId,
    ) {}

    /**
     * @return Builder<Booking>
     */
    public function query(): Builder
    {
        return Booking::query()
            ->with(['patient.contacts', 'clinic'])
            ->when($this->from, fn (Builder $query) => $query->whereDate('booking_date', '>=', $this->from))
            ->when($this->to, fn (Builder $query) => $query->whereDate('booking_date', '<=', $this->to))
            ->when($this->clinicId, fn (Builder $query) => $query->where('clinic_id', $this->clinicId))
            ->orderBy('booking_date')
            ->orderBy('id');
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['رقم', 'المريض', 'الموبايل', 'العيادة', 'التاريخ', 'النوع', 'المصدر', 'الحالة', 'رقم الدور', 'ملاحظات'];
    }

    /**
     * @param  Booking  $booking
     * @return list<int|string|null>
     */
    public function map($booking): array
    {
        return [
            $booking->id,
            $booking->patient->name,
            $booking->patient->contacts->pluck('phone')->filter()->join('، '),
            $booking->clinic->localizedName('ar'),
            $booking->booking_date->toDateString(),
            $booking->visit_type?->label(),
            $booking->source->label(),
            $booking->status->label(),
            $booking->queue_number,
            $booking->notes,
        ];
    }
}
