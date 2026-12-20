<div class="card">
    <div class="card-header"><h5 class="card-title mb-0">تقرير اليوم</h5></div>
    <div class="card-body vstack gap-3">
        <div>
            <label class="form-label">اليوم</label>
            <input class="form-control" type="date" wire:model.live="date">
        </div>
        @foreach ($groups as $section => $group)
            <div>
                <button class="btn btn-light w-100 d-flex justify-content-between align-items-center" type="button" wire:click="toggleSection('{{ $section }}')">
                    <span>{{ $group['label'] }}</span>
                    <span class="fw-semibold">{{ $group['bookings']->count() }}</span>
                </button>
                @if ($openSection === $section)
                    <div class="vstack gap-2 pt-2">
                        @forelse ($openBookings as $booking)
                            <div class="border-bottom py-2" wire:key="report-{{ $section }}-{{ $booking->id }}">
                                <div class="fw-semibold">{{ $booking->patient->name }}</div>
                                <div class="text-muted">{{ $booking->patient->contacts->firstWhere('is_primary', true)?->phone ?? $booking->patient->contacts->first()?->phone ?? 'بدون موبايل' }}</div>
                            </div>
                        @empty
                            <p class="text-muted mb-0">لا توجد أسماء في هذا البند.</p>
                        @endforelse
                    </div>
                @endif
            </div>
        @endforeach
        @if ($canExport)
            <a class="btn btn-success" href="{{ route('desk.reports.export', ['from' => $date, 'to' => $date]) }}">تصدير Excel</a>
        @endif
    </div>
</div>
