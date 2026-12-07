<?php

namespace App\Livewire\Desk;

use App\Models\Patient;
use App\Models\PatientFile;
use App\Services\Desk\PatientFileService;
use App\Support\Authorization\Permissions;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class PatientFiles extends Component
{
    use WithFileUploads;

    public int $patientId;

    public ?TemporaryUploadedFile $upload = null;

    public function mount(int $patientId): void
    {
        abort_unless(auth()->user()?->can(Permissions::PatientFilesManage), 403);
        $this->patientId = $patientId;
        $this->authorize('view', Patient::query()->findOrFail($patientId));
    }

    public function save(PatientFileService $files): void
    {
        $patient = Patient::query()->findOrFail($this->patientId);
        $this->authorize('create', PatientFile::class);

        $this->validate([
            'upload' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:8192'],
        ], [
            'upload.required' => 'اختر صورة أو ملف PDF.',
            'upload.mimes' => 'الملف يجب أن يكون صورة أو PDF.',
            'upload.max' => 'حجم الملف يجب ألا يتجاوز 8 ميجا.',
        ]);

        $files->store(auth()->user(), $patient, $this->upload);
        $this->reset('upload');
    }

    public function render()
    {
        $patient = Patient::query()->findOrFail($this->patientId);

        return view('livewire.desk.patient-files', [
            'patient' => $patient,
            'files' => $patient->files()->with('uploader')->latest()->get(),
        ]);
    }
}
