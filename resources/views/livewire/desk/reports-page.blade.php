<div class="card">
    <div class="card-header"><h5 class="card-title mb-0">تقارير الحجوزات</h5></div>
    <div class="card-body vstack gap-3">
        <div>
            <label class="form-label">من</label>
            <input class="form-control" type="date" wire:model.live="from">
        </div>
        <div>
            <label class="form-label">إلى</label>
            <input class="form-control" type="date" wire:model.live="to">
        </div>
        @foreach ($types as $type)
            <div class="d-flex justify-content-between border-bottom py-2">
                <span>{{ $type->label() }}</span>
                <span class="fw-semibold">{{ $counts[$type->value] ?? 0 }}</span>
            </div>
        @endforeach
        @if ($canExport)
            <a class="btn btn-success" href="{{ route('desk.reports.export', ['from' => $from, 'to' => $to]) }}">تصدير Excel</a>
        @endif
    </div>
</div>
