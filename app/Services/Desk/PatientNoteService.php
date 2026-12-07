<?php

namespace App\Services\Desk;

use App\Enums\NoteKind;
use App\Models\Booking;
use App\Models\Patient;
use App\Models\PatientNote;
use App\Models\User;
use App\Support\Authorization\Permissions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;

class PatientNoteService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @return Collection<int, PatientNote>
     */
    public function administrativeNotes(User $actor, Patient $patient): Collection
    {
        if (! $actor->can(Permissions::NotesAdministrativeView)) {
            throw new AuthorizationException;
        }

        return $this->notes($patient, NoteKind::Administrative);
    }

    /**
     * @return Collection<int, PatientNote>
     */
    public function clinicalNotes(User $actor, Patient $patient): Collection
    {
        if (! $actor->can(Permissions::NotesClinicalView)) {
            throw new AuthorizationException;
        }

        return $this->notes($patient, NoteKind::Clinical);
    }

    public function create(User $actor, Patient $patient, NoteKind $kind, string $body, ?Booking $booking = null): PatientNote
    {
        $this->assertCanManage($actor, $kind);
        $body = trim($body);

        if ($body === '') {
            throw new DeskRuleException('body', 'نص الملاحظة مطلوب.');
        }

        $note = PatientNote::query()->create([
            'patient_id' => $patient->id,
            'booking_id' => $booking?->id,
            'kind' => $kind,
            'body' => $body,
            'author_id' => $actor->id,
        ]);

        $this->audit->record($actor, 'note.created', $note, [
            'before_body' => null,
            'after_body' => $body,
            'reason' => null,
            'kind' => $kind->value,
        ]);

        return $note;
    }

    public function update(User $actor, PatientNote $note, string $body, string $reason): PatientNote
    {
        $this->assertCanManage($actor, $note->kind);
        $body = trim($body);
        $reason = trim($reason);

        if ($body === '') {
            throw new DeskRuleException('body', 'نص الملاحظة مطلوب.');
        }

        if ($reason === '') {
            throw new DeskRuleException('reason', 'سبب التعديل مطلوب.');
        }

        $before = $note->body;

        $this->audit->record($actor, 'note.updated', $note, [
            'before_body' => $before,
            'after_body' => $body,
            'reason' => $reason,
            'kind' => $note->kind->value,
        ]);

        $note->body = $body;
        $note->save();

        return $note;
    }

    public function delete(User $actor, PatientNote $note, string $reason): void
    {
        $this->assertCanManage($actor, $note->kind);
        $reason = trim($reason);

        if ($reason === '') {
            throw new DeskRuleException('reason', 'سبب الحذف مطلوب.');
        }

        $this->audit->record($actor, 'note.deleted', $note, [
            'before_body' => $note->body,
            'after_body' => null,
            'reason' => $reason,
            'kind' => $note->kind->value,
        ]);

        $note->forceFill([
            'deleted_by' => $actor->id,
            'delete_reason' => $reason,
        ])->save();

        $note->delete();
    }

    /**
     * @return Collection<int, PatientNote>
     */
    private function notes(Patient $patient, NoteKind $kind): Collection
    {
        return $patient->notes()
            ->where('kind', $kind)
            ->with('author')
            ->latest()
            ->get();
    }

    private function assertCanManage(User $actor, NoteKind $kind): void
    {
        $permission = $kind === NoteKind::Clinical
            ? Permissions::NotesClinicalManage
            : Permissions::NotesAdministrativeManage;

        if (! $actor->can($permission)) {
            throw new AuthorizationException;
        }
    }
}
