<div class="vstack gap-3" wire:poll.5s>
    <div class="card">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">العيادة</label>
                    <select class="form-select" wire:model.live="clinicId">
                        @foreach ($clinics as $clinic)
                            <option value="{{ $clinic->id }}">{{ $clinic->localizedName('ar') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">اليوم</label>
                    <input class="form-control" type="date" wire:model.live="date">
                </div>
            </div>
        </div>
    </div>
    @error('status') <div class="alert alert-danger">{{ $message }}</div> @enderror
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">داخل الكشف</h5></div>
                <div class="card-body">
                    @if ($current)
                        <h5 class="mb-1">{{ $current->patient->name }} — رقم {{ $current->queue_number }}</h5>
                        <p class="text-primary fw-semibold mb-1">{{ $current->waitedFor() }}</p>
                        <p class="text-muted">وصل {{ $current->arrived_at?->format('H:i') }}</p>
                        @include('livewire.desk.partials.booking-request', ['booking' => $current])
                        <div class="d-flex flex-wrap gap-2 mt-3">
                            @can('consultation.complete')
                                <button class="btn btn-success" type="button" wire:click="complete({{ $current->id }})">إنهاء الكشف</button>
                            @endcan
                            <button class="btn btn-light" type="button" wire:click="openPatient({{ $current->patient_id }})">الملف</button>
                        </div>
                    @else
                        <p class="text-muted mb-0">لا يوجد مريض داخل الكشف.</p>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">التالي</h5></div>
                <div class="card-body">
                    @if ($next)
                        <h5 class="mb-1">{{ $next->patient->name }} — رقم {{ $next->queue_number }}</h5>
                        <p class="text-primary fw-semibold mb-1">{{ $next->waitedFor() }}</p>
                        <p class="text-muted">وصل {{ $next->arrived_at?->format('H:i') }}</p>
                        @include('livewire.desk.partials.booking-request', ['booking' => $next])
                        @if ($next->priority_reason)
                            <span class="badge bg-warning-subtle text-warning">{{ $next->priority_reason->label() }}@if ($next->priority_note) — {{ $next->priority_note }} @endif</span>
                        @endif
                        @can('consultation.start')
                            <div class="mt-3">
                                <button class="btn btn-primary" type="button" wire:click="start({{ $next->id }})">بدء الكشف</button>
                            </div>
                        @endcan
                    @else
                        <p class="text-muted mb-0">لا يوجد منتظر.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h5 class="card-title mb-0">المنتظرون ({{ $waiting->count() }})</h5></div>
        <div class="card-body">
            @foreach ($waiting as $booking)
                <div class="queue-turn" wire:key="doctor-wait-{{ $booking->id }}">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <strong>{{ $booking->queue_number }} — {{ $booking->patient->name }}</strong>
                        <span class="text-primary fw-semibold">{{ $booking->waitedFor() }}</span>
                        <span class="text-muted">وصل {{ $booking->arrived_at?->format('H:i') }}</span>
                        @if ($booking->priority_reason)
                            <span class="badge bg-warning-subtle text-warning">{{ $booking->priority_reason->label() }}@if ($booking->priority_note) — {{ $booking->priority_note }} @endif</span>
                        @endif
                    </div>
                    @include('livewire.desk.partials.booking-request', ['booking' => $booking])
                    <div class="d-flex flex-wrap gap-2 mt-2">
                        <button class="btn btn-light btn-sm" type="button" wire:click="openPatient({{ $booking->patient_id }})">ملاحظات</button>
                        @can('consultation.start')
                            <button class="btn btn-primary btn-sm" type="button" wire:click="start({{ $booking->id }})">بدء</button>
                        @endcan
                    </div>
                    @include('livewire.desk.partials.reorder-controls', ['booking' => $booking])
                </div>
            @endforeach
        </div>
    </div>
    @if ($patient)
        <div class="card">
            <div class="card-header"><h5 class="card-title mb-0">{{ $patient->name }}</h5></div>
            <div class="card-body vstack gap-3">
                @if ($openVisit)
                    @include('livewire.desk.partials.booking-request', ['booking' => $openVisit])
                @endif
                @can('notes.clinical.manage')
                    <form class="vstack gap-3" wire:submit="saveNote">
                        <div>
                            <label class="form-label">ملاحظة سريرية</label>
                            <textarea class="form-control" wire:model="noteBody" rows="3"></textarea>
                        </div>
                        @if ($editingNoteId)
                            <div>
                                <label class="form-label">سبب التعديل</label>
                                <input class="form-control" wire:model="noteReason">
                            </div>
                        @endif
                        @error('body') <div class="text-danger">{{ $message }}</div> @enderror
                        @error('reason') <div class="text-danger">{{ $message }}</div> @enderror
                        <div><button class="btn btn-primary" type="submit">حفظ</button></div>
                    </form>
                @endcan
                <h6>ملاحظات سريرية</h6>
                @foreach ($clinicalNotes as $note)
                    <article wire:key="clinical-{{ $note->id }}">
                        <p class="mb-1">{{ $note->body }}</p>
                        <p class="text-muted mb-1">{{ $note->author->name }} — {{ $note->created_at->format('Y-m-d H:i') }}</p>
                        @can('notes.clinical.manage')
                            <button class="btn btn-light btn-sm" type="button" wire:click="editNote({{ $note->id }})">تعديل</button>
                        @endcan
                    </article>
                @endforeach
                @if ($administrativeNotes->isNotEmpty())
                    <h6>ملاحظات إدارية</h6>
                    @foreach ($administrativeNotes as $note)
                        <p>{{ $note->body }}</p>
                    @endforeach
                @endif
                @can('patient_files.manage')
                    <livewire:desk.patient-files :patient-id="$patient->id" :key="'doctor-files-'.$patient->id" />
                @endcan
            </div>
        </div>
    @endif
</div>
