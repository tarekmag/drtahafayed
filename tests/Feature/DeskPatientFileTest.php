<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Livewire\Desk\PatientFiles;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\PatientFile;
use App\Models\User;
use App\Support\Authorization\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\InteractsWithDesk;
use Tests\TestCase;

class DeskPatientFileTest extends TestCase
{
    use InteractsWithDesk, RefreshDatabase;

    public function test_a_secretary_or_doctor_can_upload_a_private_file_for_a_patient(): void
    {
        Storage::fake('local');
        $secretary = $this->deskUser(RoleName::Secretary);
        $doctor = $this->deskUser(RoleName::Doctor);
        $patient = Patient::factory()->create(['name' => 'منى']);

        Livewire::actingAs($secretary)
            ->test(PatientFiles::class, ['patientId' => $patient->id])
            ->set('upload', UploadedFile::fake()->image('rx.jpg'))
            ->call('save')
            ->assertHasNoErrors();

        $file = PatientFile::query()->first();

        $this->assertNotNull($file);
        $this->assertSame($patient->id, $file->patient_id);
        $this->assertSame($secretary->id, $file->uploaded_by);
        Storage::disk('local')->assertExists($file->path);
        $this->assertNotNull(AuditLog::query()->where('action', 'patient_file.uploaded')->first());

        $this->actingAs($doctor)
            ->get(route('desk.patient-files.show', [$patient, $file]))
            ->assertOk();

        $other = Patient::factory()->create();
        $this->actingAs($doctor)
            ->get(route('desk.patient-files.show', [$other, $file]))
            ->assertNotFound();
    }

    public function test_an_account_without_the_file_permission_cannot_open_a_patient_file(): void
    {
        Storage::fake('local');
        $doctor = $this->deskUser(RoleName::Doctor);
        $patient = Patient::factory()->create();
        $file = $patient->files()->create([
            'uploaded_by' => $doctor->id,
            'original_name' => 'rx.jpg',
            'path' => 'patient-files/'.$patient->id.'/rx.jpg',
            'mime' => 'image/jpeg',
            'size' => 10,
        ]);
        Storage::disk('local')->put($file->path, 'image');

        $user = User::factory()->create();
        $user->givePermissionTo(Permissions::DeskAccess);

        $this->actingAs($user)
            ->get(route('desk.patient-files.show', [$patient, $file]))
            ->assertForbidden();

        auth()->logout();

        $this->get(route('desk.patient-files.show', [$patient, $file]))
            ->assertRedirect(route('desk.login'));
    }
}
