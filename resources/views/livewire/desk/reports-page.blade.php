<div class="card">
    <div class="card-header"><h5 class="card-title mb-0">تقارير الحجوزات</h5></div>
    <div class="card-body vstack gap-3">
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label">من</label>
                <input class="form-control" type="date" wire:model.live="from">
            </div>
            <div class="col-md-3">
                <label class="form-label">إلى</label>
                <input class="form-control" type="date" wire:model.live="to">
            </div>
            <div class="col-md-4">
                <label class="form-label">العيادة</label>
                <select class="form-select" wire:model.live="clinicId">
                    <option value="">كل العيادات</option>
                    @foreach ($clinics as $clinic)
                        <option value="{{ $clinic->id }}">{{ $clinic->localizedName('ar') }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        @if ($canExport)
            <div>
                <a class="btn btn-success" href="{{ route('desk.reports.export', ['from' => $from, 'to' => $to, 'clinic_id' => $clinicId]) }}">تصدير Excel</a>
            </div>
        @endif
    </div>
</div>
