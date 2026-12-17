<?php

namespace App\Livewire\Desk;

use App\Services\Desk\MetricsReader;
use App\Support\Desk\CurrentClinic;
use Livewire\Component;

class Dashboard extends Component
{
    public string $from = '';

    public string $to = '';

    public function mount(): void
    {
        $this->from = today()->toDateString();
        $this->to = today()->toDateString();
    }

    public function render()
    {
        return view('livewire.desk.dashboard', [
            'metrics' => app(MetricsReader::class)->forRange($this->from, $this->to, CurrentClinic::id()),
        ]);
    }
}
