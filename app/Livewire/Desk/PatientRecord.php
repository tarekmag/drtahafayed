<?php

namespace App\Livewire\Desk;

use App\Enums\NoteKind;
use App\Models\Patient;
use App\Models\PatientNote;
use App\Models\User;
use App\Services\Desk\PatientNoteService;
use App\Support\Authorization\Permissions;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PatientRecord extends Component
{
    use RunsDeskRules;

    #[Locked]
    public int $patientId;

    #[Locked]
    public string $kind = 'administrative';

    public string $noteBody = '';

    public string $noteReason = '';

    public ?int $editingNoteId = null;

    public function mount(int $patientId, string $kind = 'administrative'): void
    {
        $this->patientId = $patientId;
        $this->kind = NoteKind::from($kind)->value;
        $this->authorize('view', Patient::query()->findOrFail($patientId));
    }

    public function saveNote(PatientNoteService $notes): void
    {
        $patient = $this->patient();
        $kind = NoteKind::from($this->kind);
        $actor = auth()->user();

        $saved = $this->runDesk(function () use ($notes, $patient, $kind, $actor): void {
            if ($this->editingNoteId) {
                $note = $patient->notes()->where('kind', $kind)->findOrFail($this->editingNoteId);
                $this->authorize('update', $note);
                $notes->update($actor, $note, $this->noteBody, $this->noteReason);
            } else {
                abort_unless($actor->can($this->managePermission()), 403);
                $notes->create($actor, $patient, $kind, $this->noteBody);
            }
        });

        if ($saved) {
            $this->reset('noteBody', 'noteReason', 'editingNoteId');
        }
    }

    public function editNote(int $noteId): void
    {
        $note = $this->patient()->notes()->where('kind', NoteKind::from($this->kind))->findOrFail($noteId);
        $this->authorize('update', $note);
        $this->editingNoteId = $note->id;
        $this->noteBody = $note->body;
        $this->noteReason = '';
    }

    public function deleteNote(int $noteId, PatientNoteService $notes): void
    {
        $note = $this->patient()->notes()->where('kind', NoteKind::from($this->kind))->findOrFail($noteId);
        $this->authorize('delete', $note);
        $this->runDesk(fn () => $notes->delete(auth()->user(), $note, $this->noteReason));

        if ($this->editingNoteId === $noteId) {
            $this->reset('noteBody', 'noteReason', 'editingNoteId');
        }
    }

    public function render(PatientNoteService $notes)
    {
        $patient = $this->patient();
        $kind = NoteKind::from($this->kind);
        $actor = auth()->user();
        $other = $kind === NoteKind::Clinical ? NoteKind::Administrative : NoteKind::Clinical;

        return view('livewire.desk.patient-record', [
            'patient' => $patient,
            'kind' => $kind,
            'canWrite' => $actor->can($this->managePermission()),
            'notes' => $actor->can($this->viewPermission($kind))
                ? $this->notesFor($notes, $actor, $patient, $kind)
                : collect(),
            'otherNotes' => $actor->can($this->viewPermission($other))
                ? $this->notesFor($notes, $actor, $patient, $other)
                : collect(),
            'otherLabel' => $other === NoteKind::Clinical ? 'ملاحظات الكشف' : 'ملاحظات إدارية',
        ]);
    }

    private function patient(): Patient
    {
        return Patient::query()->findOrFail($this->patientId);
    }

    private function managePermission(): string
    {
        return NoteKind::from($this->kind) === NoteKind::Clinical
            ? Permissions::NotesClinicalManage
            : Permissions::NotesAdministrativeManage;
    }

    private function viewPermission(NoteKind $kind): string
    {
        return $kind === NoteKind::Clinical
            ? Permissions::NotesClinicalView
            : Permissions::NotesAdministrativeView;
    }

    /**
     * @return Collection<int, PatientNote>
     */
    private function notesFor(PatientNoteService $notes, User $actor, Patient $patient, NoteKind $kind): Collection
    {
        return $kind === NoteKind::Clinical
            ? $notes->clinicalNotes($actor, $patient)
            : $notes->administrativeNotes($actor, $patient);
    }
}
