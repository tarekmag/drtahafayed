<?php

namespace App\Livewire\Desk;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\VisitType;
use App\Models\Booking;
use App\Services\Desk\BookingService;
use App\Services\Desk\QueueService;
use App\Support\Authorization\Permissions;
use App\Support\Desk\CurrentClinic;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

class QueuePage extends Component
{
    use ReordersQueue;
    use RunsDeskRules;

    public string $date = '';

    public ?int $openId = null;

    public ?int $editingId = null;

    public string $editVisitType = '';

    public string $editDate = '';

    public string $editSource = 'phone';

    public string $editNotes = '';

    public ?string $saved = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can(Permissions::QueueView), 403);
        $this->date = CurrentClinic::workingDate();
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

        if ($this->openId === $bookingId) {
            $this->openId = null;
            $this->resetEdit();

            return;
        }

        $this->openId = $bookingId;

        if ($this->editingId !== $bookingId) {
            $this->resetEdit();
        }
    }

    public function edit(int $bookingId): void
    {
        $booking = Booking::query()->findOrFail($bookingId);
        $this->authorize('view', $booking);
        $this->saved = null;
        $this->openId = $booking->id;
        $this->editingId = $booking->id;
        $this->editVisitType = $booking->visit_type->value;
        $this->editDate = $booking->booking_date->toDateString();
        $this->editSource = $booking->source->value;
        $this->editNotes = (string) $booking->notes;
    }

    public function saveEdit(BookingService $bookings): void
    {
        $this->saved = null;
        $this->validate([
            'editVisitType' => ['required', Rule::enum(VisitType::class)],
            'editDate' => ['required', 'date'],
            'editSource' => ['required', Rule::enum(BookingSource::class)],
            'editNotes' => ['nullable', 'string', 'max:2000'],
        ], [
            'editVisitType.required' => 'اختَر نوع الزيارة.',
            'editDate.required' => 'اختَر تاريخ الحجز.',
            'editDate.date' => 'تاريخ الحجز غير صحيح.',
            'editSource.required' => 'اختَر مصدر الحجز.',
        ]);

        $saved = $this->runDesk(function () use ($bookings): void {
            $booking = Booking::query()->with('clinic')->findOrFail($this->editingId);
            $this->authorize('update', $booking);
            $bookings->update(
                $booking,
                $booking->clinic,
                $this->editDate,
                BookingSource::from($this->editSource),
                $this->editNotes,
                auth()->user(),
                VisitType::from($this->editVisitType),
            );
        });

        if ($saved) {
            $this->resetEdit();
            $this->saved = 'تم حفظ الحجز.';
        }
    }

    public function arrive(int $bookingId, QueueService $queue): void
    {
        $booking = Booking::query()->findOrFail($bookingId);
        $this->authorize('arrive', $booking);
        $this->runDesk(fn () => $queue->arrive($booking, auth()->user()));
    }

    public function markNoShow(int $bookingId, BookingService $bookings): void
    {
        $booking = Booking::query()->findOrFail($bookingId);
        $this->authorize('update', $booking);
        $this->runDesk(fn () => $bookings->markNoShow($booking, auth()->user()));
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
                ->orderByRaw('sort_order is null')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

        return view('livewire.desk.queue-page', [
            'bookings' => $bookings,
            'waiting' => $bookings->where('status', BookingStatus::Arrived)->values(),
            'visitTypes' => VisitType::cases(),
            'sources' => BookingSource::cases(),
        ]);
    }

    private function resetEdit(): void
    {
        $this->reset('editingId', 'editNotes');
        $this->editVisitType = '';
        $this->editSource = 'phone';
        $this->editDate = '';
    }
}
