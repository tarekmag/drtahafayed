<div class="vstack gap-3">
    <h6 class="mb-0">الملفات</h6>
    <form class="vstack gap-3" wire:submit="save">
        <div>
            <label class="form-label">صورة أو ملف، مثل الروشتة</label>
            <input class="form-control" type="file" wire:model="upload" accept="image/jpeg,image/png,image/webp,application/pdf" data-compress-image>
        </div>
        <div class="text-muted" wire:loading wire:target="upload">جاري تجهيز الملف…</div>
        @error('upload') <div class="text-danger">{{ $message }}</div> @enderror
        <div><button class="btn btn-primary" type="submit" wire:loading.attr="disabled" wire:target="save,upload">رفع الملف</button></div>
    </form>
    @forelse ($files as $file)
        <article class="border rounded p-3" wire:key="patient-file-{{ $file->id }}">
            @if ($file->isImage())
                <img class="file-preview mb-2" src="{{ route('desk.patient-files.show', [$patient, $file]) }}" alt="{{ $file->original_name }}">
            @endif
            <a href="{{ route('desk.patient-files.show', [$patient, $file]) }}" target="_blank" rel="noopener">{{ $file->original_name }}</a>
            <p class="text-muted mb-0">{{ $file->uploader?->name }} — {{ $file->created_at->format('Y-m-d H:i') }}</p>
        </article>
    @empty
        <p class="text-muted mb-0">لا توجد ملفات لهذا المريض.</p>
    @endforelse
</div>
