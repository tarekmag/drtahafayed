<?php

namespace App\Policies;

use App\Models\PatientFile;
use App\Models\User;
use App\Support\Authorization\Permissions;

class PatientFilePolicy
{
    public function view(User $user, PatientFile $file): bool
    {
        return $user->can(Permissions::PatientFilesManage);
    }

    public function create(User $user): bool
    {
        return $user->can(Permissions::PatientFilesManage);
    }
}
