<?php

namespace App\Livewire\Desk;

use App\Enums\VisitType;
use App\Models\Booking;
use App\Support\Authorization\Permissions;
use App\Support\Desk\CurrentClinic;
use Livewire\Component;

class ReportsPage extends Component
{
    public string $from = '';

    public string $to = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can(Permissions::ReportsView), 403);
        $from = request()->string('from')->toString();
        $to = request()->string('to')->toString();
        $this->from = $from !== '' ? $from : today()->startOfMonth()->toDateString();
        $this->to = $to !== '' ? $to : today()->toDateString();
    }

    public function render()
    {
        $clinicId = CurrentClinic::id();
        $counts = $clinicId === null
            ? []
            : Booking::query()
                ->where('clinic_id', $clinicId)
                ->whereBetween('booking_date', [$this->from, $this->to])
                ->selectRaw('visit_type, COUNT(*) as total')
                ->groupBy('visit_type')
                ->pluck('total', 'visit_type')
                ->map(fn ($total): int => (int) $total)
                ->all();

        return view('livewire.desk.reports-page', [
            'types' => VisitType::cases(),
            'counts' => $counts,
            'canExport' => auth()->user()->can(Permissions::ReportsExport),
        ]);
    }
}
