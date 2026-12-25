<?php

namespace App\Livewire\Desk;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\VisitType;
use App\Models\Booking;
use App\Support\Authorization\Permissions;
use App\Support\Desk\CurrentClinic;
use Illuminate\Support\Collection;
use Livewire\Component;

class ReportsPage extends Component
{
    public string $from = '';

    public string $to = '';

    public ?string $openSection = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can(Permissions::ReportsView), 403);

        $today = CurrentClinic::workingDate();
        $date = request()->string('date')->toString();
        $from = request()->string('from')->toString();
        $to = request()->string('to')->toString();

        $this->from = $from !== '' ? $from : ($date !== '' ? $date : $today);
        $this->to = $to !== '' ? $to : ($date !== '' ? $date : $today);
        $this->normalizeRange();
    }

    public function updatedFrom(): void
    {
        $this->normalizeRange();
        $this->openSection = null;
    }

    public function updatedTo(): void
    {
        $this->normalizeRange();
        $this->openSection = null;
    }

    public function toggleSection(string $section): void
    {
        abort_unless(auth()->user()->can(Permissions::ReportsView), 403);

        if (! in_array($section, $this->sections(), true)) {
            return;
        }

        $this->openSection = $this->openSection === $section ? null : $section;
    }

    public function render()
    {
        $clinicId = CurrentClinic::id();
        $bookings = $clinicId === null
            ? collect()
            : Booking::query()
                ->with('patient.contacts')
                ->where('clinic_id', $clinicId)
                ->whereDate('booking_date', '>=', $this->from)
                ->whereDate('booking_date', '<=', $this->to)
                ->orderBy('booking_date')
                ->orderBy('id')
                ->get();

        $groups = $this->groups($bookings);

        return view('livewire.desk.reports-page', [
            'groups' => $groups,
            'sourceCounts' => $this->sourceCounts($bookings),
            'openBookings' => $this->openSection === null ? collect() : ($groups[$this->openSection]['bookings'] ?? collect()),
            'canExport' => auth()->user()->can(Permissions::ReportsExport),
        ]);
    }

    /**
     * @return list<string>
     */
    private function sections(): array
    {
        return [
            ...array_map(fn (VisitType $type): string => $type->value, VisitType::cases()),
            'no_show',
            'ultrasound',
        ];
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return array<string, array{label: string, bookings: Collection<int, Booking>}>
     */
    private function groups(Collection $bookings): array
    {
        $groups = [];

        foreach (VisitType::cases() as $type) {
            $groups[$type->value] = [
                'label' => $type->label(),
                'bookings' => $bookings
                    ->filter(fn (Booking $booking): bool => $booking->status === BookingStatus::Completed && $booking->visit_type === $type)
                    ->values(),
            ];
        }

        $groups['no_show'] = [
            'label' => 'لم يحضر',
            'bookings' => $bookings
                ->filter(fn (Booking $booking): bool => $booking->status === BookingStatus::NoShow)
                ->values(),
        ];

        $groups['ultrasound'] = [
            'label' => 'سونار',
            'bookings' => $bookings
                ->filter(fn (Booking $booking): bool => $booking->had_ultrasound && $booking->status !== BookingStatus::Cancelled)
                ->values(),
        ];

        return $groups;
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return list<array{label: string, count: int}>
     */
    private function sourceCounts(Collection $bookings): array
    {
        $counts = [];

        foreach (BookingSource::cases() as $source) {
            $counts[] = [
                'label' => $source->label(),
                'count' => $bookings->filter(fn (Booking $booking): bool => $booking->source === $source)->count(),
            ];
        }

        return $counts;
    }

    private function normalizeRange(): void
    {
        $today = CurrentClinic::workingDate();

        if ($this->from === '') {
            $this->from = $today;
        }

        if ($this->to === '') {
            $this->to = $today;
        }

        if ($this->from > $this->to) {
            [$this->from, $this->to] = [$this->to, $this->from];
        }
    }
}
