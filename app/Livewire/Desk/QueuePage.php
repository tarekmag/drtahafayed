<?php

namespace App\Livewire\Desk;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\Desk\QueueService;
use App\Support\Authorization\Permissions;
use App\Support\Desk\CurrentClinic;
use Livewire\Component;

class QueuePage extends Component
{
    use ReordersQueue;
    use RunsDeskRules;

    public string $date = '';

    public ?int $openId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can(Permissions::QueueView), 403);
        $this->date = today()->toDateString();
    }

    public function toggle(int $bookingId): void
    {
        $booking = Booking::query()->findOrFail($bookingId);
        $this->authorize('view', $booking);
        $this->openId = $this->openId === $bookingId ? null : $bookingId;
    }

    public function arrive(int $bookingId, QueueService $queue): void
    {
        $booking = Booking::query()->findOrFail($bookingId);
        $this->authorize('arrive', $booking);
        $this->runDesk(fn () => $queue->arrive($booking, auth()->user()));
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
                ->orderByRaw('sort_order is null')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

        return view('livewire.desk.queue-page', [
            'bookings' => $bookings,
            'waiting' => $bookings->where('status', BookingStatus::Arrived)->values(),
        ]);
    }
}
