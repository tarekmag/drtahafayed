<div class="vstack gap-3">
    <h6 class="mb-0">{{ $kind === \App\Enums\NoteKind::Clinical ? 'ملاحظات الكشف' : 'ملاحظات' }}</h6>
    @foreach ($notes as $note)
        <article wire:key="record-note-{{ $note->id }}">
            <p class="mb-1">{{ $note->body }}</p>
            <p class="text-muted mb-1">{{ $note->author->name }} — {{ $note->created_at->format('Y-m-d H:i') }}</p>
            @if ($canWrite)
                <button class="btn btn-light btn-sm" type="button" wire:click="editNote({{ $note->id }})">تعديل</button>
            @endif
        </article>
    @endforeach
    @if ($canWrite)
        <form class="vstack gap-3" wire:submit="saveNote">
            <div>
                <label class="form-label">إضافة كلام</label>
                <textarea class="form-control" wire:model="noteBody" rows="3"></textarea>
            </div>
            @if ($editingNoteId)
                <div>
                    <label class="form-label">سبب التعديل أو الحذف</label>
                    <input class="form-control" wire:model="noteReason">
                </div>
                <div>
                    <button class="btn btn-danger" type="button" wire:click="deleteNote({{ $editingNoteId }})">حذف مع تسجيل السبب</button>
                </div>
            @endif
            @error('body') <div class="text-danger">{{ $message }}</div> @enderror
            @error('reason') <div class="text-danger">{{ $message }}</div> @enderror
            <div><button class="btn btn-primary" type="submit">حفظ الكلام</button></div>
        </form>
    @endif
    @if ($otherNotes->isNotEmpty())
        <h6 class="mb-0">{{ $otherLabel }}</h6>
        @foreach ($otherNotes as $note)
            <article wire:key="record-other-{{ $note->id }}">
                <p class="mb-1">{{ $note->body }}</p>
                <p class="text-muted mb-0">{{ $note->author->name }} — {{ $note->created_at->format('Y-m-d H:i') }}</p>
            </article>
        @endforeach
    @endif
    @can('patient_files.manage')
        <livewire:desk.patient-files :patient-id="$patientId" :key="'patient-files-'.$patientId" />
    @endcan
</div>
