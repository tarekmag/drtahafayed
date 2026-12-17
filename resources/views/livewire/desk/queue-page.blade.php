<div class="vstack gap-3" wire:poll.10s>
    <div class="card">
        <div class="card-body vstack gap-3">
            <div>
                <label class="form-label">اليوم</label>
                <input class="form-control" type="date" wire:model.live="date">
            </div>
            <div class="d-flex justify-content-between">
                <span class="desk-stat-label">المنتظرون</span>
                <strong>{{ $waiting->count() }}</strong>
            </div>
        </div>
    </div>
    @error('status') <div class="alert alert-danger">{{ $message }}</div> @enderror
    @error('sort_order') <div class="alert alert-danger">{{ $message }}</div> @enderror
    @foreach ($bookings as $booking)
        <article class="card patient-row {{ $openId === $booking->id ? 'is-open' : '' }}" wire:key="queue-{{ $booking->id }}">
            <button class="patient-row-toggle" type="button" wire:click="toggle({{ $booking->id }})">
                <span class="patient-row-main">
                    <span class="patient-row-number">{{ $booking->queue_number ?? '—' }}</span>
                    <span class="patient-row-name">{{ $booking->patient->name }}</span>
                </span>
                <span class="patient-row-side">
                    <span class="patient-row-type">{{ $booking->visit_type->label() }}</span>
                    <i class="ri-arrow-down-s-line patient-row-chevron"></i>
                </span>
            </button>
            @if ($openId === $booking->id)
                <div class="patient-row-body">
                    <div class="text-muted">{{ $booking->status->label() }} @if ($booking->arrived_at) — وصل {{ $booking->arrived_at->format('H:i') }} @endif</div>
                    @include('livewire.desk.partials.booking-request', ['booking' => $booking])
                    @can('queue.arrive')
                        @if (in_array($booking->status, [\App\Enums\BookingStatus::New, \App\Enums\BookingStatus::Confirmed], true))
                            <button class="btn btn-success" type="button" wire:click="arrive({{ $booking->id }})">وصل المريض</button>
                        @endif
                    @endcan
                    @include('livewire.desk.partials.reorder-controls', ['booking' => $booking])
                    <livewire:desk.patient-record :patient-id="$booking->patient_id" kind="administrative" :key="'queue-record-'.$booking->id" />
                </div>
            @endif
        </article>
    @endforeach
</div>
