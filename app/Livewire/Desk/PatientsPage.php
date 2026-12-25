<?php

namespace App\Livewire\Desk;

use App\Enums\ContactLabel;
use App\Enums\NoteKind;
use App\Enums\VisitType;
use App\Models\Patient;
use App\Services\Desk\PatientNoteService;
use App\Services\Desk\PatientService;
use App\Support\Authorization\Permissions;
use App\Support\PhoneNumber;
use Livewire\Attributes\On;
use Livewire\Component;

class PatientsPage extends Component
{
    use RunsDeskRules;

    public string $search = '';

    public ?int $patientId = null;

    public string $patientName = '';

    public string $newPhone = '';

    public string $contactLabel = 'family';

    public string $noteBody = '';

    public string $noteReason = '';

    public ?int $editingNoteId = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Patient::class);
    }

    public function choose(int $patientId): void
    {
        $patient = Patient::query()->findOrFail($patientId);
        $this->authorize('view', $patient);
        $this->patientId = $patient->id;
        $this->patientName = $patient->name;
        $this->reset('noteBody', 'noteReason', 'editingNoteId', 'newPhone');
    }

    #[On('patient-identity-saved')]
    public function refreshAfterPatientSave(): void
    {
        if ($this->patientId === null) {
            return;
        }

        $this->patientName = Patient::query()->findOrFail($this->patientId)->name;
    }

    public function saveName(): void
    {
        $patient = $this->patient();
        $this->authorize('update', $patient);
        $this->validate(['patientName' => ['required', 'string', 'max:120']]);
        $patient->name = trim($this->patientName);
        $patient->save();
    }

    public function addPhone(): void
    {
        $patient = $this->patient();
        $this->authorize('update', $patient);
        $phone = PhoneNumber::normalize($this->newPhone);

        if ($phone === null) {
            $this->addError('newPhone', 'أدخل رقم موبايل أو اترك المريض بدون رقم.');

            return;
        }

        $patient->contacts()->create([
            'phone' => $phone,
            'label' => ContactLabel::from($this->contactLabel),
            'is_primary' => $patient->contacts()->doesntExist(),
        ]);

        $this->newPhone = '';
    }

    public function saveNote(PatientNoteService $notes): void
    {
        $patient = $this->patient();
        $actor = auth()->user();

        $saved = $this->runDesk(function () use ($notes, $patient, $actor): void {
            if ($this->editingNoteId) {
                $note = $patient->notes()->where('kind', NoteKind::Administrative)->findOrFail($this->editingNoteId);
                $this->authorize('update', $note);
                $notes->update($actor, $note, $this->noteBody, $this->noteReason);
            } else {
                abort_unless($actor->can(Permissions::NotesAdministrativeManage), 403);
                $notes->create($actor, $patient, NoteKind::Administrative, $this->noteBody);
            }
        });

        if ($saved) {
            $this->reset('noteBody', 'noteReason', 'editingNoteId');
        }
    }

    public function editNote(int $noteId): void
    {
        $note = $this->patient()->notes()->where('kind', NoteKind::Administrative)->findOrFail($noteId);
        $this->authorize('update', $note);
        $this->editingNoteId = $note->id;
        $this->noteBody = $note->body;
        $this->noteReason = '';
    }

    public function deleteNote(int $noteId, PatientNoteService $notes): void
    {
        $note = $this->patient()->notes()->where('kind', NoteKind::Administrative)->findOrFail($noteId);
        $this->authorize('delete', $note);
        $this->runDesk(fn () => $notes->delete(auth()->user(), $note, $this->noteReason));
    }

    public function deletePatient(PatientService $patients): void
    {
        $patient = $this->patient();
        $this->authorize('delete', $patient);

        $deleted = $this->runDesk(fn () => $patients->delete($patient, auth()->user()));

        if ($deleted) {
            $this->reset('patientId', 'patientName', 'newPhone', 'noteBody', 'noteReason', 'editingNoteId');
        }
    }

    public function render(PatientService $patients)
    {
        $patient = $this->patientId
            ? Patient::query()->with(['contacts', 'bookings.clinic'])->find($this->patientId)
            : null;

        $results = $this->search === '' ? collect() : $patients->search($this->search);

        if ($patient !== null && $results->doesntContain(fn (Patient $result): bool => $result->id === $patient->id)) {
            $results->prepend($patient);
        }

        return view('livewire.desk.patients-page', [
            'results' => $results,
            'patient' => $patient,
            'labels' => ContactLabel::cases(),
            'visitTypes' => VisitType::cases(),
        ]);
    }

    private function patient(): Patient
    {
        return Patient::query()->findOrFail($this->patientId);
    }
}
