<div>
    <label class="visually-hidden" for="desk-clinic">العيادة</label>
    <select id="desk-clinic" class="form-select" wire:model.live="clinicId">
        @foreach ($clinics as $clinic)
            <option value="{{ $clinic->id }}">{{ $clinic->localizedName('ar') }}</option>
        @endforeach
    </select>
</div>
