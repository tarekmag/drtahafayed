<div class="vstack gap-3" wire:poll.5s>
    <div class="card">
        <div class="card-body">
            <label class="form-label">اليوم</label>
            <input class="form-control" type="date" wire:model.live="date">
        </div>
    </div>
    @error('status') <div class="alert alert-danger">{{ $message }}</div> @enderror
    @error('form') <div class="alert alert-danger">{{ $message }}</div> @enderror
    @forelse ($bookings as $booking)
        <article class="card patient-row {{ $openId === $booking->id ? 'is-open' : '' }}" wire:key="doctor-{{ $booking->id }}">
            <button class="patient-row-toggle" type="button" wire:click="toggle({{ $booking->id }})" aria-expanded="{{ $openId === $booking->id ? 'true' : 'false' }}">
                <span class="patient-row-main">
                    <span class="patient-row-number">{{ $booking->queue_number }}</span>
                    <span class="patient-row-name">{{ $booking->patient->name }}</span>
                </span>
                <span class="patient-row-side">
                    <span class="patient-row-type">{{ $booking->visit_type->label() }}</span>
                </span>
                <i class="ri-arrow-down-s-line patient-row-chevron"></i>
            </button>
            @if ($openId === $booking->id)
                <div class="patient-row-body">
                    <div class="text-primary fw-semibold">{{ $booking->waitedFor() }}</div>
                    <div class="text-muted">{{ $booking->visit_type->label() }} @if ($booking->arrived_at) — وصل {{ $booking->arrived_at->format('H:i') }} @endif</div>
                    @include('livewire.desk.partials.booking-request', ['booking' => $booking])
                    <div class="patient-row-actions">
                        @can('consultation.complete')
                            <button class="btn btn-success" type="button" wire:click="complete({{ $booking->id }})">تم الكشف</button>
                            <button class="btn {{ $booking->had_ultrasound ? 'btn-info' : 'btn-outline-info' }}" type="button" wire:click="toggleUltrasound({{ $booking->id }})">
                                {{ $booking->had_ultrasound ? 'تم عمل سونار' : 'عمل سونار' }}
                            </button>
                        @endcan
                        @can('cancel', $booking)
                            <button class="btn btn-danger" type="button" wire:click="cancel({{ $booking->id }})" wire:confirm="إلغاء الحجز؟">إلغاء</button>
                        @endcan
                    </div>
                    <livewire:desk.patient-identity :patient-id="$booking->patient_id" :key="'doctor-identity-'.$booking->id" />
                    @include('livewire.desk.partials.patient-history', ['patient' => $booking->patient, 'exceptBookingId' => $booking->id])
                    <livewire:desk.patient-record :patient-id="$booking->patient_id" kind="clinical" :key="'doctor-record-'.$booking->id" />
                </div>
            @endif
        </article>
    @empty
        <div class="card"><div class="card-body text-muted mb-0">لا يوجد مرضى بانتظار الكشف.</div></div>
    @endforelse
</div>
