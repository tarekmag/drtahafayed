<?php

namespace App\Livewire\Desk;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\Desk\BookingService;
use App\Services\Desk\ConsultationService;
use App\Support\Authorization\Permissions;
use App\Support\Desk\CurrentClinic;
use Livewire\Attributes\On;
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
            $this->date = CurrentClinic::workingDate();
        }
    }

    public function updatedDate(): void
    {
        if ($this->date === '') {
            $this->date = CurrentClinic::workingDate();
        }
    }

    #[On('patient-identity-saved')]
    public function refreshAfterPatientSave(): void {}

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

    public function toggleUltrasound(int $bookingId, ConsultationService $consultations): void
    {
        $booking = Booking::query()->findOrFail($bookingId);
        $this->authorize('completeConsultation', $booking);
        $this->runDesk(fn () => $consultations->toggleUltrasound($booking, auth()->user()));
    }

    public function render()
    {
        $clinicId = CurrentClinic::id();
        $bookings = $clinicId === null
            ? collect()
            : Booking::query()
                ->with(['patient.contacts', 'patient.bookings.clinic'])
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
