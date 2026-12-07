<div class="vstack gap-3">
    <div class="card">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">من</label>
                    <input class="form-control" type="date" wire:model.live="from">
                </div>
                <div class="col-md-3">
                    <label class="form-label">إلى</label>
                    <input class="form-control" type="date" wire:model.live="to">
                </div>
            </div>
        </div>
    </div>
    <div class="row g-3">
        @foreach ([
            ['حجوزات اليوم', $metrics->today, 'ri-calendar-check-fill', 'today'],
            ['حجوزات الغد', $metrics->tomorrow, 'ri-calendar-event-fill', 'tomorrow'],
            ['خلال الفترة', $metrics->rangeTotal, 'ri-bar-chart-box-fill', 'range'],
            ['غير مؤكد', $metrics->unconfirmed, 'ri-time-fill', 'pending'],
            ['مؤكد', $metrics->confirmed, 'ri-checkbox-circle-fill', 'confirmed'],
            ['ملغي', $metrics->cancelled, 'ri-close-circle-fill', 'cancelled'],
        ] as [$label, $value, $icon, $tone])
            <div class="col-xl-2 col-md-4">
                <div class="card card-animate desk-stat">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-grow-1">
                                <p class="desk-stat-label">{{ $label }}</p>
                            </div>
                            <span class="desk-stat-icon desk-tone-{{ $tone }}">
                                <i class="{{ $icon }}"></i>
                            </span>
                        </div>
                        <h4 class="desk-stat-value">{{ $value }}</h4>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">لكل عيادة</h5></div>
                <div class="card-body">
                    @foreach ($metrics->byClinic as $row)
                        <div class="d-flex justify-content-between border-bottom py-2">
                            <span>{{ $row['name'] }}</span>
                            <span class="fw-semibold">{{ $row['total'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">حسب المصدر</h5></div>
                <div class="card-body">
                    @forelse ($metrics->bySource as $source => $total)
                        <div class="d-flex justify-content-between border-bottom py-2">
                            <span>{{ \App\Enums\BookingSource::tryFrom((string) $source)?->label() ?? $source }}</span>
                            <span class="fw-semibold">{{ $total }}</span>
                        </div>
                    @empty
                        <p class="text-muted mb-0">لا توجد حجوزات في الفترة.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
