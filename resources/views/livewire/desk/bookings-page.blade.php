<div class="vstack gap-3">
    @if ($saved) <div class="alert alert-success">{{ $saved }}</div> @endif
    @error('form') <div class="alert alert-danger">{{ $message }}</div> @enderror

    @can('bookings.create')
        <form class="card" wire:submit="save">
            <div class="card-header"><h5 class="card-title mb-0">{{ $editingId ? 'تعديل الحجز' : 'حجز جديد' }}</h5></div>
            <div class="card-body vstack gap-3">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">اسم المريض</label>
                        <input class="form-control" wire:model.live.debounce.300ms="patientName" @disabled($editingId)>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">الموبايل</label>
                        <input class="form-control" wire:model.live.debounce.300ms="phone" @disabled($editingId)>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">صلة الرقم</label>
                        <select class="form-select" wire:model="contactLabel" @disabled($editingId)>
                            @foreach ($labels as $label)
                                <option value="{{ $label->value }}">{{ $label->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">العيادة</label>
                        <select class="form-select" wire:model.live="clinicId">
                            <option value="">اختر</option>
                            @foreach ($clinics as $clinic)
                                <option value="{{ $clinic->id }}">{{ $clinic->localizedName('ar') }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">التاريخ</label>
                        <input class="form-control" type="date" wire:model="bookingDate">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">المصدر</label>
                        <select class="form-select" wire:model="source">
                            @foreach ($sources as $item)
                                @if ($item !== \App\Enums\BookingSource::Website)
                                    <option value="{{ $item->value }}">{{ $item->label() }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="form-label">ملاحظات</label>
                    <textarea class="form-control" wire:model="notes" rows="2"></textarea>
                </div>
                @if ($errors->any())
                    <div class="alert alert-danger mb-0">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                @if (! $editingId && $candidates->isNotEmpty())
                    <div class="vstack gap-2">
                        <strong>مرضى مطابقون. اختر الموجود أو أكّد مريضاً جديداً.</strong>
                        @foreach ($candidates as $candidate)
                            <div class="border rounded p-3" wire:key="candidate-{{ $candidate->id }}">
                                <button class="btn btn-light btn-sm" type="button" wire:click="choosePatient({{ $candidate->id }})">اختيار</button>
                                {{ $candidate->name }}
                                — {{ $candidate->contacts->pluck('phone')->filter()->join('، ') ?: 'بدون موبايل' }}
                                <div class="text-muted">
                                    @foreach ($candidate->bookings->sortByDesc('booking_date')->take(3) as $old)
                                        {{ $old->booking_date->toDateString() }} {{ $old->clinic->localizedName('ar') }} {{ $old->status->label() }}
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if (! $editingId)
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" wire:model="confirmNewPatient" id="confirm-new-patient">
                        <label class="form-check-label" for="confirm-new-patient">تأكيد إنشاء مريض جديد بعد مراجعة النتائج</label>
                    </div>
                @endif
                @if ($selectedPatientId) <div class="alert alert-success mb-0">تم اختيار المريض رقم {{ $selectedPatientId }}</div> @endif
                <div><button class="btn btn-primary" type="submit">حفظ</button></div>
            </div>
        </form>
    @endcan

    <div class="card">
        <div class="card-body">
            <div class="row g-3 mb-3">
                <div class="col-md-3">
                    <label class="form-label">بحث</label>
                    <input class="form-control" type="search" wire:model.live.debounce.300ms="search" placeholder="الاسم أو الموبايل">
                </div>
                <div class="col-md-3">
                    <label class="form-label">العيادة</label>
                    <select class="form-select" wire:model.live="filterClinic">
                        <option value="">الكل</option>
                        @foreach ($clinics as $clinic)
                            <option value="{{ $clinic->id }}">{{ $clinic->localizedName('ar') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">التاريخ</label>
                    <input class="form-control" type="date" wire:model.live="filterDate">
                </div>
                <div class="col-md-2">
                    <label class="form-label">الحالة</label>
                    <select class="form-select" wire:model.live="filterStatus">
                        <option value="">الكل</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}">{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">المصدر</label>
                    <select class="form-select" wire:model.live="filterSource">
                        <option value="">الكل</option>
                        @foreach ($sources as $item)
                            <option value="{{ $item->value }}">{{ $item->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>المريض</th>
                            <th>العيادة</th>
                            <th>التاريخ</th>
                            <th>المصدر</th>
                            <th>الحالة</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($bookings as $booking)
                            @php
                                $others = $booking->patient->contacts->pluck('phone')->filter()->flatMap(
                                    fn ($phone) => ($sharedContacts[$phone] ?? collect())->where('patient_id', '!=', $booking->patient_id)
                                );
                            @endphp
                            <tr wire:key="booking-{{ $booking->id }}">
                                <td>
                                    {{ $booking->patient->name }}
                                    <div class="text-muted">{{ $booking->patient->contacts->pluck('phone')->filter()->join('، ') ?: 'بدون موبايل' }}</div>
                                    @include('livewire.desk.partials.booking-request', ['booking' => $booking])
                                    @if ($others->isNotEmpty())
                                        <div class="badge bg-warning-subtle text-warning">نفس الرقم مستخدم مع: {{ $others->map(fn ($contact) => $contact->patient->name)->unique()->join('، ') }}</div>
                                    @endif
                                </td>
                                <td>{{ $booking->clinic->localizedName('ar') }}</td>
                                <td>{{ $booking->booking_date->toDateString() }}</td>
                                <td>{{ $booking->source->label() }}</td>
                                <td><span class="badge bg-primary-subtle text-primary">{{ $booking->status->label() }}</span></td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        @can('bookings.update')
                                            <button class="btn btn-light btn-sm" type="button" wire:click="edit({{ $booking->id }})">تعديل</button>
                                            @if ($booking->status === \App\Enums\BookingStatus::New)
                                                <button class="btn btn-success btn-sm" type="button" wire:click="confirmBooking({{ $booking->id }})">تأكيد</button>
                                            @endif
                                            @if (in_array($booking->status, [\App\Enums\BookingStatus::New, \App\Enums\BookingStatus::Confirmed], true))
                                                <button class="btn btn-warning btn-sm" type="button" wire:click="markNoShow({{ $booking->id }})">لم يحضر</button>
                                            @endif
                                        @endcan
                                        @can('bookings.cancel')
                                            @if (in_array($booking->status, [\App\Enums\BookingStatus::New, \App\Enums\BookingStatus::Confirmed, \App\Enums\BookingStatus::Arrived], true))
                                                <button class="btn btn-danger btn-sm" type="button" wire:click="cancelBooking({{ $booking->id }})" wire:confirm="إلغاء الحجز؟">إلغاء</button>
                                            @endif
                                        @endcan
                                        @can('bookings.delete')
                                            <button class="btn btn-outline-danger btn-sm" type="button" wire:click="deleteBooking({{ $booking->id }})" wire:confirm="حذف الحجز نهائياً؟">حذف</button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $bookings->links() }}</div>
        </div>
    </div>
</div>
