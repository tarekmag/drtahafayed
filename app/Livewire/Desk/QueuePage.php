<?php

namespace App\Livewire\Desk;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Clinic;
use App\Services\Desk\QueueService;
use App\Support\Authorization\Permissions;
use Livewire\Component;

class QueuePage extends Component
{
    use ReordersQueue;
    use RunsDeskRules;

    public string $clinicId = '';

    public string $date = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can(Permissions::QueueView), 403);
        $this->date = today()->toDateString();
        $this->clinicId = (string) Clinic::query()->where('is_active', true)->orderBy('sort')->value('id');
    }

    public function arrive(int $bookingId, QueueService $queue): void
    {
        $booking = Booking::query()->findOrFail($bookingId);
        $this->authorize('arrive', $booking);
        $this->runDesk(fn () => $queue->arrive($booking, auth()->user()));
    }

    public function render()
    {
        $bookings = $this->clinicId === ''
            ? collect()
            : Booking::query()
                ->with('patient.contacts')
                ->where('clinic_id', $this->clinicId)
                ->whereDate('booking_date', $this->date)
                ->orderByRaw('sort_order is null')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

        return view('livewire.desk.queue-page', [
            'clinics' => Clinic::query()->where('is_active', true)->orderBy('sort')->get(),
            'bookings' => $bookings,
            'waiting' => $bookings->where('status', BookingStatus::Arrived)->values(),
        ]);
    }
}
