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
    @if ($saved) <div class="alert alert-success">{{ $saved }}</div> @endif
    @error('status') <div class="alert alert-danger">{{ $message }}</div> @enderror
    @error('sort_order') <div class="alert alert-danger">{{ $message }}</div> @enderror
    @error('form') <div class="alert alert-danger">{{ $message }}</div> @enderror
    @foreach ($bookings as $booking)
        @php
            $canMarkAttendance = in_array($booking->status, [\App\Enums\BookingStatus::New, \App\Enums\BookingStatus::Confirmed], true);
        @endphp
        <article class="card patient-row {{ $openId === $booking->id ? 'is-open' : '' }}" wire:key="queue-{{ $booking->id }}">
            <div class="patient-row-bar">
                <button class="patient-row-toggle" type="button" wire:click="toggle({{ $booking->id }})" aria-expanded="{{ $openId === $booking->id ? 'true' : 'false' }}">
                    <span class="patient-row-main">
                        <span class="patient-row-number">{{ $booking->queue_number ?? '—' }}</span>
                        <span class="patient-row-name">{{ $booking->patient->name }}</span>
                    </span>
                    <span class="patient-row-side">
                        <span class="patient-row-type">{{ $booking->visit_type->label() }}</span>
                    </span>
                    <i class="ri-arrow-down-s-line patient-row-chevron"></i>
                </button>
                <div class="patient-row-icons">
                    @can('queue.arrive')
                        @if ($canMarkAttendance)
                            <button class="btn btn-success patient-row-icon" type="button" wire:click="arrive({{ $booking->id }})" aria-label="حضر">
                                <i class="ri-user-follow-line"></i>
                            </button>
                        @endif
                    @endcan
                    @can('bookings.update')
                        @if ($canMarkAttendance)
                            <button class="btn btn-warning patient-row-icon" type="button" wire:click="markNoShow({{ $booking->id }})" aria-label="لم يحضر">
                                <i class="ri-user-unfollow-line"></i>
                            </button>
                        @endif
                        <button class="btn btn-light patient-row-icon" type="button" wire:click="edit({{ $booking->id }})" aria-label="تعديل">
                            <i class="ri-pencil-line"></i>
                        </button>
                    @endcan
                </div>
            </div>
            @if ($openId === $booking->id)
                <div class="patient-row-body">
                    <livewire:desk.patient-identity :patient-id="$booking->patient_id" :key="'queue-identity-'.$booking->id" />
                    <div class="text-muted">{{ $booking->status->label() }} @if ($booking->arrived_at) — وصل {{ $booking->arrived_at->format('H:i') }} @endif</div>
                    @include('livewire.desk.partials.booking-request', ['booking' => $booking])
                    @if ($editingId === $booking->id)
                        @can('update', $booking)
                            @if ($canMarkAttendance)
                                <form class="vstack gap-3" wire:submit="saveEdit">
                                    <div>
                                        <label class="form-label">نوع الزيارة</label>
                                        <select class="form-select" wire:model="editVisitType">
                                            @foreach ($visitTypes as $type)
                                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="form-label">التاريخ</label>
                                        <input class="form-control" type="date" wire:model="editDate">
                                    </div>
                                    <div>
                                        <label class="form-label">المصدر</label>
                                        <select class="form-select" wire:model="editSource">
                                            @foreach ($sources as $item)
                                                @if ($item !== \App\Enums\BookingSource::Website || $editSource === $item->value)
                                                    <option value="{{ $item->value }}">{{ $item->label() }}</option>
                                                @endif
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="form-label">ملاحظات</label>
                                        <textarea class="form-control" wire:model="editNotes" rows="2"></textarea>
                                    </div>
                                    @error('editVisitType') <div class="text-danger">{{ $message }}</div> @enderror
                                    @error('editDate') <div class="text-danger">{{ $message }}</div> @enderror
                                    @error('editSource') <div class="text-danger">{{ $message }}</div> @enderror
                                    <button class="btn btn-primary" type="submit">حفظ التعديل</button>
                                </form>
                            @endif
                        @endcan
                    @endif
                    @include('livewire.desk.partials.reorder-controls', ['booking' => $booking])
                    @include('livewire.desk.partials.patient-history', ['patient' => $booking->patient, 'exceptBookingId' => $booking->id])
                    <livewire:desk.patient-record :patient-id="$booking->patient_id" kind="administrative" :key="'queue-record-'.$booking->id" />
                </div>
            @endif
        </article>
    @endforeach
</div>
