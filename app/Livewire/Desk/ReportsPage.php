<?php

namespace App\Livewire\Desk;

use App\Models\Clinic;
use App\Support\Authorization\Permissions;
use Livewire\Component;

class ReportsPage extends Component
{
    public string $from = '';

    public string $to = '';

    public string $clinicId = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can(Permissions::ReportsView), 403);
        $this->from = today()->startOfMonth()->toDateString();
        $this->to = today()->toDateString();
    }

    public function render()
    {
        return view('livewire.desk.reports-page', [
            'clinics' => Clinic::query()->where('is_active', true)->orderBy('sort')->get(),
            'canExport' => auth()->user()->can(Permissions::ReportsExport),
        ]);
    }
}
