<div class="vstack gap-3">
    <div class="card">
        <div class="card-body vstack gap-3">
            <div>
                <label class="form-label">من</label>
                <input class="form-control" type="date" wire:model.live="from">
            </div>
            <div>
                <label class="form-label">إلى</label>
                <input class="form-control" type="date" wire:model.live="to">
            </div>
        </div>
    </div>
    <div class="vstack gap-3">
        @foreach ([
            ['حجوزات اليوم', $metrics->today, 'ri-calendar-check-fill', 'today', route('desk.bookings', ['date' => today()->toDateString()])],
            ['حجوزات الغد', $metrics->tomorrow, 'ri-calendar-event-fill', 'tomorrow', route('desk.bookings', ['date' => today()->addDay()->toDateString()])],
            ['خلال الفترة', $metrics->rangeTotal, 'ri-bar-chart-box-fill', 'range', route('desk.reports', ['from' => $from, 'to' => $to])],
        ] as [$label, $value, $icon, $tone, $href])
            <a class="card card-animate desk-stat text-reset" href="{{ $href }}">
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
            </a>
        @endforeach
        @foreach (\App\Enums\VisitType::cases() as $type)
            <a class="card card-animate desk-stat text-reset" href="{{ route('desk.bookings', ['type' => $type->value]) }}">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <p class="desk-stat-label">{{ $type->heading() }}</p>
                        </div>
                        <span class="desk-stat-icon desk-tone-today">
                            <i class="ri-arrow-left-s-line"></i>
                        </span>
                    </div>
                    <h4 class="desk-stat-value">{{ $metrics->byType[$type->value] ?? 0 }}</h4>
                </div>
            </a>
        @endforeach
    </div>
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
