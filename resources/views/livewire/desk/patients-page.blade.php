<div class="vstack gap-3">
    <div class="card">
        <div class="card-body">
            <label class="form-label">بحث بالاسم أو الموبايل</label>
            <input class="form-control" type="search" wire:model.live.debounce.300ms="search">
        </div>
    </div>
    @foreach ($results as $result)
        <article class="card patient-row {{ $patient && $patient->id === $result->id ? 'is-open' : '' }}" wire:key="patient-{{ $result->id }}">
            <button class="patient-row-toggle" type="button" wire:click="choose({{ $result->id }})">
                <span class="patient-row-main">
                    <span class="patient-row-name">{{ $result->name }}</span>
                </span>
                <span class="patient-row-side">
                    <i class="ri-arrow-down-s-line patient-row-chevron"></i>
                </span>
            </button>
            @if ($patient && $patient->id === $result->id)
                <div class="patient-row-body">
                    @can('patients.update')
                        <form class="vstack gap-3" wire:submit="saveName">
                            <div>
                                <label class="form-label">الاسم</label>
                                <input class="form-control" wire:model="patientName">
                            </div>
                            <button class="btn btn-primary" type="submit">حفظ الاسم</button>
                        </form>
                        <form class="vstack gap-3" wire:submit="addPhone">
                            <div>
                                <label class="form-label">موبايل إضافي</label>
                                <input class="form-control" wire:model="newPhone">
                            </div>
                            <div>
                                <label class="form-label">الصلة</label>
                                <select class="form-select" wire:model="contactLabel">
                                    @foreach ($labels as $label)
                                        <option value="{{ $label->value }}">{{ $label->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button class="btn btn-light" type="submit">إضافة الرقم</button>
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
                            <p class="mb-1">{{ $booking->booking_date->toDateString() }} — {{ $booking->visit_type->label() }} — {{ $booking->status->label() }}</p>
                            @include('livewire.desk.partials.booking-request', ['booking' => $booking])
                        </div>
                    @endforeach
                    <livewire:desk.patient-record :patient-id="$patient->id" kind="administrative" :key="'patient-record-'.$patient->id" />
                </div>
            @endif
        </article>
    @endforeach
</div>
