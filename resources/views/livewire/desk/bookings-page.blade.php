<div class="vstack gap-3" x-data="bookingDraft(@js($visitType !== '' ? $visitType : 'all'))" x-init="start()" @input.debounce.400ms="persist()" @change="persist()" @booking-saved.window="clear()" @online.window="flush()" @pageshow.window="flush()" @desk-booking-offline.window="markOffline()">
    @if ($saved) <div class="alert alert-success">{{ $saved }}</div> @endif
    @error('form') <div class="alert alert-danger">{{ $message }}</div> @enderror
    @error('clinicId') <div class="alert alert-danger">{{ $message }}</div> @enderror

    @can('bookings.create')
        <form class="card" data-booking-form @submit.prevent="submitBooking">
            <div class="card-header"><h5 class="card-title mb-0">{{ $formTitle }}</h5></div>
            <div class="card-body vstack gap-3">
                <div class="booking-name-age">
                    <div class="booking-name-field">
                        <label class="form-label">اسم المريض</label>
                        <input class="form-control" data-draft="patientName" wire:model.live.debounce.300ms="patientName">
                    </div>
                    <div class="booking-age-field">
                        <label class="form-label">السن</label>
                        <input class="form-control" data-draft="age" type="number" min="0" max="120" inputmode="numeric" wire:model="age">
                    </div>
                </div>
                @if ($candidates->isNotEmpty())
                    <div class="vstack gap-2">
                        <strong>مرضى سابقون</strong>
                        @foreach ($candidates as $candidate)
                            <button class="btn btn-light text-start" type="button" wire:key="candidate-{{ $candidate->id }}" wire:click="choosePatient({{ $candidate->id }})">
                                {{ $candidate->name }}
                                <span class="text-muted">— {{ $candidate->contacts->pluck('phone')->filter()->join('، ') ?: 'بدون موبايل' }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
                @if ($selectedPatientId)
                    <div class="alert alert-success mb-0">تم اختيار {{ $patientName }}</div>
                @endif
                <div>
                    <label class="form-label">الموبايل</label>
                    <input class="form-control" data-draft="phone" wire:model.live.debounce.300ms="phone">
                </div>
                <div>
                    <label class="form-label">التاريخ</label>
                    <input class="form-control" data-draft="bookingDate" type="date" wire:model="bookingDate">
                </div>
                @unless ($lockedType)
                    <div>
                        <label class="form-label">نوع الحجز</label>
                        <select class="form-select" data-draft="formVisitType" wire:model="formVisitType">
                            @foreach ($visitTypes as $type)
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                @endunless
                <div>
                    <label class="form-label">المصدر</label>
                    <select class="form-select" data-draft="source" wire:model="source">
                        @foreach ($sources as $item)
                            @if ($item !== \App\Enums\BookingSource::Website)
                                <option value="{{ $item->value }}">{{ $item->label() }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">ملاحظات</label>
                    <textarea class="form-control" data-draft="notes" wire:model="notes" rows="2"></textarea>
                </div>
                @if ($errors->any())
                    <div class="alert alert-danger mb-0">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif
                <div class="alert alert-danger mb-0" x-show="notice !== ''" x-cloak x-text="notice"></div>
                <div class="alert alert-warning mb-0" data-offline-notice x-show="pending" x-cloak>
                    الحجز محفوظ على الجهاز. هيتسجل تلقائيًا لما النت يرجع.
                </div>
                <div>
                    <button class="btn btn-primary w-100" type="submit" :disabled="saving">
                        <span x-show="!saving">حفظ</span>
                        <span x-show="saving" x-cloak>جاري الحفظ...</span>
                    </button>
                </div>
            </div>
        </form>
    @endcan

    <div class="card">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-lg-4">
                    <label class="form-label">بحث</label>
                    <input class="form-control" type="search" wire:model.live.debounce.300ms="search" placeholder="الاسم أو الموبايل">
                </div>
                <div class="col-12 col-md-4 col-lg-3">
                    <label class="form-label">التاريخ</label>
                    <input class="form-control" type="date" wire:model.live="filterDate">
                </div>
                <div class="col-12 col-md-4 col-lg-2">
                    <label class="form-label">الحالة</label>
                    <select class="form-select" wire:model.live="filterStatus">
                        <option value="">الكل</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}">{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4 col-lg-3">
                    <label class="form-label">المصدر</label>
                    <select class="form-select" wire:model.live="filterSource">
                        <option value="">الكل</option>
                        @foreach ($sources as $item)
                            <option value="{{ $item->value }}">{{ $item->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>

    @forelse ($bookings as $booking)
        @php
            $others = $booking->patient->contacts->pluck('phone')->filter()->flatMap(
                fn ($phone) => ($sharedContacts[$phone] ?? collect())->where('patient_id', '!=', $booking->patient_id)
            );
        @endphp
        <article class="card patient-row {{ $openId === $booking->id ? 'is-open' : '' }}" wire:key="booking-{{ $booking->id }}">
            <button class="patient-row-toggle" type="button" wire:click="toggle({{ $booking->id }})" aria-expanded="{{ $openId === $booking->id ? 'true' : 'false' }}">
                <span class="patient-row-main">
                    <span class="patient-row-name">{{ $booking->patient->name }}</span>
                </span>
                <span class="patient-row-side">
                    <span class="patient-row-type">{{ $booking->visit_type->label() }}</span>
                    <span class="patient-row-status is-{{ $booking->status->value }}">{{ $booking->status->label() }}</span>
                </span>
                <i class="ri-arrow-down-s-line patient-row-chevron"></i>
            </button>
            @if ($openId === $booking->id)
                <div class="patient-row-body">
                    <livewire:desk.patient-identity :patient-id="$booking->patient_id" :key="'booking-identity-'.$booking->id" />
                    <div class="text-muted">
                        {{ $booking->booking_date->toDateString() }}
                        — {{ $booking->source->label() }}
                        — {{ $booking->status->label() }}
                    </div>
                    @include('livewire.desk.partials.booking-request', ['booking' => $booking])
                    @if ($others->isNotEmpty())
                        <div class="badge bg-warning-subtle text-warning">نفس الرقم مستخدم مع: {{ $others->map(fn ($contact) => $contact->patient->name)->unique()->join('، ') }}</div>
                    @endif
                    <div class="patient-row-actions">
                        @can('bookings.update')
                            <button class="btn btn-light" type="button" wire:click="edit({{ $booking->id }})">تعديل</button>
                            @if (in_array($booking->status, [\App\Enums\BookingStatus::New, \App\Enums\BookingStatus::Confirmed], true))
                                <button class="btn btn-warning" type="button" wire:click="markNoShow({{ $booking->id }})">لم يحضر</button>
                            @endif
                        @endcan
                        @can('bookings.cancel')
                            @if (in_array($booking->status, [\App\Enums\BookingStatus::New, \App\Enums\BookingStatus::Confirmed, \App\Enums\BookingStatus::Arrived], true))
                                <button class="btn btn-danger" type="button" wire:click="cancelBooking({{ $booking->id }})" wire:confirm="إلغاء الحجز؟">إلغاء</button>
                            @endif
                        @endcan
                        @can('bookings.delete')
                            <button class="btn btn-outline-danger" type="button" wire:click="deleteBooking({{ $booking->id }})" wire:confirm="حذف الحجز نهائياً؟">حذف</button>
                        @endcan
                    </div>
                    @if ($editingId === $booking->id)
                        <form class="vstack gap-3" wire:submit="saveEdit">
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
                            <button class="btn btn-primary" type="submit">حفظ التعديل</button>
                        </form>
                    @endif
                    <livewire:desk.patient-record :patient-id="$booking->patient_id" kind="administrative" :key="'booking-record-'.$booking->id" />
                </div>
            @endif
        </article>
    @empty
        <div class="card"><div class="card-body text-muted">لا توجد حجوزات.</div></div>
    @endforelse

    <div>{{ $bookings->links() }}</div>
</div>
