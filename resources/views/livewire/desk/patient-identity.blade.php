<div class="patient-identity">
    @if ($saved) <div class="alert alert-success mb-0">{{ $saved }}</div> @endif
    @error('form') <div class="alert alert-danger mb-0">{{ $message }}</div> @enderror

    @if ($editing)
        <form class="vstack gap-3" wire:submit="save">
            <div>
                <label class="form-label">اسم المريض</label>
                <input class="form-control" wire:model="name">
            </div>
            <div>
                <label class="form-label">الموبايل</label>
                <input class="form-control" wire:model="phone">
            </div>
            <div class="booking-age-field">
                <label class="form-label">السن</label>
                <input class="form-control" type="number" min="0" max="120" inputmode="numeric" wire:model="age">
            </div>
            @error('name') <div class="text-danger">{{ $message }}</div> @enderror
            @error('phone') <div class="text-danger">{{ $message }}</div> @enderror
            @error('age') <div class="text-danger">{{ $message }}</div> @enderror
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-primary" type="submit">حفظ بيانات المريض</button>
                <button class="btn btn-light" type="button" wire:click="cancel">إلغاء</button>
            </div>
        </form>
    @else
        <div class="patient-identity-row">
            <div>
                <div class="fw-semibold">{{ $name }}</div>
                <div class="text-muted">{{ $phone !== '' ? $phone : 'بدون موبايل' }}</div>
                @if ($age !== '')
                    <div class="text-muted">السن: {{ $age }}</div>
                @endif
            </div>
            @if ($canUpdate)
                <button class="btn btn-light patient-identity-edit" type="button" wire:click="edit" aria-label="تعديل بيانات المريض">
                    <i class="ri-pencil-line"></i>
                </button>
            @endif
        </div>
    @endif
</div>
