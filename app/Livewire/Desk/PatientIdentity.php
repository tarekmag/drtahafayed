<?php

namespace App\Livewire\Desk;

use App\Models\Patient;
use App\Services\Desk\PatientService;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PatientIdentity extends Component
{
    use RunsDeskRules;

    #[Locked]
    public int $patientId;

    public bool $editing = false;

    public string $name = '';

    public string $phone = '';

    public string $age = '';

    public ?string $saved = null;

    public function mount(int $patientId): void
    {
        $patient = Patient::query()->with('contacts')->findOrFail($patientId);
        $this->authorize('view', $patient);
        $this->patientId = $patient->id;
        $this->fillFrom($patient);
    }

    public function edit(): void
    {
        $patient = $this->patient();
        $this->authorize('update', $patient);
        $this->saved = null;
        $this->editing = true;
        $this->fillFrom($patient);
    }

    public function cancel(): void
    {
        $this->editing = false;
        $this->saved = null;
        $this->resetErrorBag();
        $this->fillFrom($this->patient());
    }

    public function save(PatientService $patients): void
    {
        $this->saved = null;
        $this->age = trim($this->age);

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'age' => $this->age === '' ? ['nullable'] : ['integer', 'min:0', 'max:120'],
        ], [
            'name.required' => 'اسم المريض مطلوب.',
            'age.integer' => 'السن غير صحيح.',
            'age.min' => 'السن غير صحيح.',
            'age.max' => 'السن غير صحيح.',
        ]);

        $saved = $this->runDesk(function () use ($patients): void {
            $patient = $this->patient();
            $this->authorize('update', $patient);
            $patients->update(
                $patient,
                $this->name,
                $this->phone !== '' ? $this->phone : null,
                auth()->user(),
                $this->age === '' ? null : (int) $this->age,
            );
        });

        if ($saved) {
            $this->editing = false;
            $this->fillFrom($this->patient());
            $this->saved = 'تم حفظ بيانات المريض.';
            $this->dispatch('patient-identity-saved');
        }
    }

    public function render()
    {
        $patient = $this->patient();

        return view('livewire.desk.patient-identity', [
            'patient' => $patient,
            'canUpdate' => auth()->user()?->can('update', $patient) ?? false,
        ]);
    }

    private function patient(): Patient
    {
        return Patient::query()->with('contacts')->findOrFail($this->patientId);
    }

    private function fillFrom(Patient $patient): void
    {
        $primary = $patient->contacts->firstWhere('is_primary', true) ?? $patient->contacts->first();
        $this->name = $patient->name;
        $this->phone = (string) $primary?->phone;
        $this->age = $patient->age !== null ? (string) $patient->age : '';
    }
}
