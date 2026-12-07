<div class="vstack gap-3">
    <div class="card">
        <div class="card-body">
            <label class="form-label">بحث بالاسم أو الموبايل</label>
            <input class="form-control" type="search" wire:model.live.debounce.300ms="search">
        </div>
    </div>
    @foreach ($results as $result)
        <button class="btn btn-light text-start" type="button" wire:click="choose({{ $result->id }})" wire:key="patient-{{ $result->id }}">
            {{ $result->name }} — {{ $result->contacts->pluck('phone')->filter()->join('، ') ?: 'بدون موبايل' }}
        </button>
    @endforeach

    @if ($patient)
        <div class="card">
            <div class="card-header"><h5 class="card-title mb-0">{{ $patient->name }}</h5></div>
            <div class="card-body vstack gap-3">
                @can('patients.update')
                    <form class="row g-3 align-items-end" wire:submit="saveName">
                        <div class="col-md-6">
                            <label class="form-label">الاسم</label>
                            <input class="form-control" wire:model="patientName">
                        </div>
                        <div class="col-md-3">
                            <button class="btn btn-primary" type="submit">حفظ الاسم</button>
                        </div>
                    </form>
                    <form class="row g-3 align-items-end" wire:submit="addPhone">
                        <div class="col-md-4">
                            <label class="form-label">موبايل إضافي</label>
                            <input class="form-control" wire:model="newPhone">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">الصلة</label>
                            <select class="form-select" wire:model="contactLabel">
                                @foreach ($labels as $label)
                                    <option value="{{ $label->value }}">{{ $label->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button class="btn btn-light" type="submit">إضافة الرقم</button>
                        </div>
                    </form>
                    @error('newPhone') <div class="text-danger">{{ $message }}</div> @enderror
                @endcan
                <div class="d-flex flex-wrap gap-2">
                    @forelse ($patient->contacts as $contact)
                        <span class="badge bg-primary-subtle text-primary">{{ $contact->phone }} ({{ $contact->label->label() }})</span>
                    @empty
                        <span class="text-muted">لا يوجد رقم موبايل.</span>
                    @endforelse
                </div>
                <h6 class="mb-0">الحجوزات السابقة</h6>
                @foreach ($patient->bookings->sortByDesc('booking_date') as $booking)
                    <div>
                        <p class="mb-1">{{ $booking->booking_date->toDateString() }} — {{ $booking->clinic->localizedName('ar') }} — {{ $booking->status->label() }}</p>
                        @include('livewire.desk.partials.booking-request', ['booking' => $booking])
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h5 class="card-title mb-0">ملاحظات إدارية</h5></div>
            <div class="card-body vstack gap-3">
                @foreach ($notes as $note)
                    <article wire:key="note-{{ $note->id }}">
                        <p class="mb-1">{{ $note->body }}</p>
                        <p class="text-muted mb-1">{{ $note->author->name }} — {{ $note->created_at->format('Y-m-d H:i') }}</p>
                        @can('notes.administrative.manage')
                            <button class="btn btn-light btn-sm" type="button" wire:click="editNote({{ $note->id }})">تعديل</button>
                        @endcan
                    </article>
                @endforeach
                @can('notes.administrative.manage')
                    <form class="vstack gap-3" wire:submit="saveNote">
                        <div>
                            <label class="form-label">الملاحظة</label>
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
                        <div><button class="btn btn-primary" type="submit">حفظ الملاحظة</button></div>
                    </form>
                @endcan
                @can('patient_files.manage')
                    <livewire:desk.patient-files :patient-id="$patient->id" :key="'patient-files-'.$patient->id" />
                @endcan
            </div>
        </div>
    @endif
</div>
