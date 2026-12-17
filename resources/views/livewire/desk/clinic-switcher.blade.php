@php($selectedClinic = $clinics->firstWhere('id', (int) $clinicId))

<div>
    <label class="visually-hidden" for="desk-clinic">العيادة</label>
    <select id="desk-clinic" class="form-select desk-clinic-select" data-clinic="{{ $selectedClinic?->slug }}" wire:model.live="clinicId">
        @foreach ($clinics as $clinic)
            <option value="{{ $clinic->id }}" data-clinic="{{ $clinic->slug }}">{{ $clinic->localizedName('ar') }}</option>
        @endforeach
    </select>
</div>
