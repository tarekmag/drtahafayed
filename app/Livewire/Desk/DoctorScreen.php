<?php

namespace App\Livewire\Desk;

use App\Enums\BookingStatus;
use App\Enums\NoteKind;
use App\Models\Booking;
use App\Models\Clinic;
use App\Models\Patient;
use App\Services\Desk\ConsultationService;
use App\Services\Desk\PatientNoteService;
use App\Support\Authorization\Permissions;
use Livewire\Attributes\Url;
use Livewire\Component;

class DoctorScreen extends Component
{
    use ReordersQueue;
    use RunsDeskRules;

    #[Url]
    public string $clinicId = '';

    #[Url]
    public string $date = '';

    public ?int $patientId = null;

    public string $noteBody = '';

    public string $noteReason = '';

    public ?int $editingNoteId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can(Permissions::QueueView), 403);
        if ($this->date === '') {
            $this->date = today()->toDateString();
        }
        if ($this->clinicId === '') {
            $this->clinicId = (string) Clinic::query()->where('is_active', true)->orderBy('sort')->value('id');
        }
    }

    public function start(int $bookingId, ConsultationService $consultations): void
    {
        $booking = Booking::query()->findOrFail($bookingId);
        $this->authorize('startConsultation', $booking);
        $this->runDesk(fn () => $consultations->start($booking, auth()->user()));
    }

    public function complete(int $bookingId, ConsultationService $consultations): void
    {
        $booking = Booking::query()->findOrFail($bookingId);
        $this->authorize('completeConsultation', $booking);
        $this->runDesk(fn () => $consultations->complete($booking, auth()->user()));
    }

    public function openPatient(int $patientId): void
    {
        $patient = Patient::query()->findOrFail($patientId);
        $this->authorize('view', $patient);
        $this->patientId = $patient->id;
        $this->reset('noteBody', 'noteReason', 'editingNoteId');
    }

    public function saveNote(PatientNoteService $notes): void
    {
        $patient = Patient::query()->findOrFail($this->patientId);
        $actor = auth()->user();

        $saved = $this->runDesk(function () use ($notes, $patient, $actor): void {
            if ($this->editingNoteId) {
                $note = $patient->notes()->where('kind', NoteKind::Clinical)->findOrFail($this->editingNoteId);
                $this->authorize('update', $note);
                $notes->update($actor, $note, $this->noteBody, $this->noteReason);
            } else {
                abort_unless($actor->can(Permissions::NotesClinicalManage), 403);
                $notes->create($actor, $patient, NoteKind::Clinical, $this->noteBody);
            }
        });

        if ($saved) {
            $this->reset('noteBody', 'noteReason', 'editingNoteId');
        }
    }

    public function editNote(int $noteId): void
    {
        $note = Patient::query()->findOrFail($this->patientId)->notes()->where('kind', NoteKind::Clinical)->findOrFail($noteId);
        $this->authorize('update', $note);
        $this->editingNoteId = $note->id;
        $this->noteBody = $note->body;
    }

    public function render(PatientNoteService $notes)
    {
        $bookings = $this->clinicId === ''
            ? collect()
            : Booking::query()
                ->with('patient')
                ->where('clinic_id', $this->clinicId)
                ->whereDate('booking_date', $this->date)
                ->whereIn('status', [
                    BookingStatus::Arrived,
                    BookingStatus::InConsultation,
                    BookingStatus::Completed,
                ])
                ->orderByRaw('sort_order is null')
                ->orderBy('sort_order')
                ->get();

        $current = $bookings->firstWhere('status', BookingStatus::InConsultation);
        $waiting = $bookings->where('status', BookingStatus::Arrived)->values();
        $patient = $this->patientId ? Patient::query()->find($this->patientId) : null;
        $openVisit = $patient
            ? ($bookings->first(fn (Booking $booking): bool => $booking->patient_id === $patient->id && $booking->status === BookingStatus::InConsultation)
                ?? $bookings->firstWhere('patient_id', $patient->id))
            : null;

        return view('livewire.desk.doctor-screen', [
            'clinics' => Clinic::query()->where('is_active', true)->orderBy('sort')->get(),
            'current' => $current,
            'next' => $waiting->first(),
            'waiting' => $waiting,
            'patient' => $patient,
            'openVisit' => $openVisit,
            'clinicalNotes' => $patient && auth()->user()->can(Permissions::NotesClinicalView)
                ? $notes->clinicalNotes(auth()->user(), $patient)
                : collect(),
            'administrativeNotes' => $patient && auth()->user()->can(Permissions::NotesAdministrativeView)
                ? $notes->administrativeNotes(auth()->user(), $patient)
                : collect(),
        ]);
    }
}
