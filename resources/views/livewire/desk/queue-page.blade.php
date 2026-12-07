<div class="vstack gap-3" wire:poll.10s>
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
    <div class="row g-3">
        <div class="col-md-3">
            <div class="card card-animate desk-stat">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <p class="desk-stat-label flex-grow-1">المنتظرون</p>
                        <span class="desk-stat-icon desk-tone-today"><i class="ri-group-fill"></i></span>
                    </div>
                    <h4 class="desk-stat-value">{{ $waiting->count() }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-animate desk-stat">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <p class="desk-stat-label flex-grow-1">التالي</p>
                        <span class="desk-stat-icon desk-tone-tomorrow"><i class="ri-user-star-fill"></i></span>
                    </div>
                    <h4 class="desk-stat-value is-name">{{ $waiting->first()?->patient->name ?? '—' }}</h4>
                </div>
            </div>
        </div>
    </div>
    @error('status') <div class="alert alert-danger">{{ $message }}</div> @enderror
    @error('sort_order') <div class="alert alert-danger">{{ $message }}</div> @enderror
    @foreach ($bookings as $booking)
        <article class="card" wire:key="queue-{{ $booking->id }}">
            <div class="card-body">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <h5 class="mb-0">{{ $booking->queue_number ? 'رقم '.$booking->queue_number : 'بدون رقم' }}</h5>
                    <span>{{ $booking->patient->name }}</span>
                    <span class="badge bg-primary-subtle text-primary">{{ $booking->status->label() }}</span>
                    @if ($booking->priority_reason)
                        <span class="badge bg-warning-subtle text-warning">{{ $booking->priority_reason->label() }}@if ($booking->priority_note) — {{ $booking->priority_note }} @endif</span>
                    @endif
                    <span class="text-muted">{{ $booking->arrived_at?->format('H:i') }}</span>
                </div>
                @include('livewire.desk.partials.booking-request', ['booking' => $booking])
                @can('queue.arrive')
                    @if (in_array($booking->status, [\App\Enums\BookingStatus::New, \App\Enums\BookingStatus::Confirmed], true))
                        <div class="mt-3">
                            <button class="btn btn-success" type="button" wire:click="arrive({{ $booking->id }})">وصل المريض</button>
                        </div>
                    @endif
                @endcan
                @include('livewire.desk.partials.reorder-controls', ['booking' => $booking])
            </div>
        </article>
    @endforeach
</div>
