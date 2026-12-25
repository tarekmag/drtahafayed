<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;
use App\Support\Authorization\Permissions;

class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permissions::PatientsView);
    }

    public function view(User $user, Patient $patient): bool
    {
        return $user->can(Permissions::PatientsView);
    }

    public function create(User $user): bool
    {
        return $user->can(Permissions::PatientsCreate);
    }

    public function update(User $user, Patient $patient): bool
    {
        return $user->can(Permissions::PatientsUpdate);
    }

    public function delete(User $user, Patient $patient): bool
    {
        return $user->can(Permissions::PatientsDelete);
    }
}
