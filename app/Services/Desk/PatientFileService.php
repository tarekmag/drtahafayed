<?php

namespace App\Services\Desk;

use App\Models\Patient;
use App\Models\PatientFile;
use App\Models\User;
use App\Support\Authorization\Permissions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class PatientFileService
{
    public function __construct(private AuditLogger $audit) {}

    public function store(User $actor, Patient $patient, UploadedFile $upload): PatientFile
    {
        if (! $actor->can(Permissions::PatientFilesManage)) {
            throw new AuthorizationException;
        }

        $path = $upload->store('patient-files/'.$patient->id, 'local');

        if ($path === false) {
            throw new DeskRuleException('upload', 'تعذر حفظ الملف.');
        }

        $file = $patient->files()->create([
            'uploaded_by' => $actor->id,
            'original_name' => $this->originalName($upload),
            'path' => $path,
            'mime' => (string) $upload->getMimeType(),
            'size' => (int) $upload->getSize(),
        ]);

        $this->audit->record($actor, 'patient_file.uploaded', $file, [
            'original_name' => $file->original_name,
            'mime' => $file->mime,
            'size' => $file->size,
        ]);

        return $file;
    }

    private function originalName(UploadedFile $upload): string
    {
        $name = Str::of($upload->getClientOriginalName())
            ->basename()
            ->replace(['/', '\\'], '-')
            ->trim()
            ->limit(180, '')
            ->toString();

        return $name !== '' ? $name : 'file';
    }
}
