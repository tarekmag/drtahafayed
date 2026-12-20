<?php

namespace App\Livewire\Desk;

use App\Enums\BookingStatus;
use App\Enums\VisitType;
use App\Models\Booking;
use App\Support\Authorization\Permissions;
use App\Support\Desk\CurrentClinic;
use Illuminate\Support\Collection;
use Livewire\Component;

class ReportsPage extends Component
{
    public string $date = '';

    public ?string $openSection = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can(Permissions::ReportsView), 403);

        $date = request()->string('date')->toString();
        $from = request()->string('from')->toString();
        $this->date = $date !== '' ? $date : ($from !== '' ? $from : CurrentClinic::workingDate());
    }

    public function updatedDate(): void
    {
        if ($this->date === '') {
            $this->date = CurrentClinic::workingDate();
        }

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
                ->whereDate('booking_date', $this->date)
                ->orderBy('id')
                ->get();

        $groups = $this->groups($bookings);

        return view('livewire.desk.reports-page', [
            'groups' => $groups,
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
}
