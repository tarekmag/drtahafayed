<?php

namespace App\Livewire\Desk;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\Desk\BookingService;
use App\Services\Desk\ConsultationService;
use App\Support\Authorization\Permissions;
use App\Support\Desk\CurrentClinic;
use Livewire\Attributes\Url;
use Livewire\Component;

class DoctorScreen extends Component
{
    use RunsDeskRules;

    #[Url]
    public string $date = '';

    public ?int $openId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can(Permissions::QueueView), 403);

        if ($this->date === '') {
            $this->date = today()->toDateString();
        }
    }

    public function toggle(int $bookingId): void
    {
        $booking = Booking::query()->findOrFail($bookingId);
        $this->authorize('view', $booking);
        $this->openId = $this->openId === $bookingId ? null : $bookingId;
    }

    public function complete(int $bookingId, ConsultationService $consultations): void
    {
        $booking = Booking::query()->findOrFail($bookingId);
        $this->authorize('completeConsultation', $booking);
        $saved = $this->runDesk(fn () => $consultations->complete($booking, auth()->user()));

        if ($saved && $this->openId === $bookingId) {
            $this->openId = null;
        }
    }

    public function cancel(int $bookingId, BookingService $bookings): void
    {
        $booking = Booking::query()->findOrFail($bookingId);
        $this->authorize('cancel', $booking);
        $saved = $this->runDesk(fn () => $bookings->cancel($booking, auth()->user()));

        if ($saved && $this->openId === $bookingId) {
            $this->openId = null;
        }
    }

    public function render()
    {
        $clinicId = CurrentClinic::id();
        $bookings = $clinicId === null
            ? collect()
            : Booking::query()
                ->with('patient')
                ->where('clinic_id', $clinicId)
                ->whereDate('booking_date', $this->date)
                ->whereIn('status', [
                    BookingStatus::Arrived,
                    BookingStatus::InConsultation,
                ])
                ->orderBy('arrived_at')
                ->orderBy('queue_number')
                ->get();

        return view('livewire.desk.doctor-screen', [
            'bookings' => $bookings,
        ]);
    }
}
