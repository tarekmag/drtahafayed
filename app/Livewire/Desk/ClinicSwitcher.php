<?php

namespace App\Livewire\Desk;

use App\Models\Clinic;
use App\Support\Desk\CurrentClinic;
use Livewire\Component;

class ClinicSwitcher extends Component
{
    public string $clinicId = '';

    public function mount(): void
    {
        $this->clinicId = (string) (CurrentClinic::id() ?? '');
    }

    public function updatedClinicId(): void
    {
        if ($this->clinicId === '' || ! ctype_digit($this->clinicId)) {
            return;
        }

        CurrentClinic::select((int) $this->clinicId);

        $referer = request()->headers->get('referer');
        $target = route('desk.home');

        if (is_string($referer) && str_starts_with($referer, url('/desk'))) {
            $target = $referer;
        }

        $this->redirect($target);
    }

    public function render()
    {
        return view('livewire.desk.clinic-switcher', [
            'clinics' => Clinic::query()->where('is_active', true)->orderBy('sort')->orderBy('id')->get(),
        ]);
    }
}
