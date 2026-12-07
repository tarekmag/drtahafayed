<?php

namespace App\Policies;

use App\Enums\NoteKind;
use App\Models\PatientNote;
use App\Models\User;
use App\Support\Authorization\Permissions;

class PatientNotePolicy
{
    public function view(User $user, PatientNote $note): bool
    {
        return $user->can($this->viewPermission($note->kind));
    }

    public function create(User $user, NoteKind $kind): bool
    {
        return $user->can($this->managePermission($kind));
    }

    public function update(User $user, PatientNote $note): bool
    {
        return $user->can($this->managePermission($note->kind));
    }

    public function delete(User $user, PatientNote $note): bool
    {
        return $user->can($this->managePermission($note->kind));
    }

    private function viewPermission(NoteKind $kind): string
    {
        return $kind === NoteKind::Clinical
            ? Permissions::NotesClinicalView
            : Permissions::NotesAdministrativeView;
    }

    private function managePermission(NoteKind $kind): string
    {
        return $kind === NoteKind::Clinical
            ? Permissions::NotesClinicalManage
            : Permissions::NotesAdministrativeManage;
    }
}
