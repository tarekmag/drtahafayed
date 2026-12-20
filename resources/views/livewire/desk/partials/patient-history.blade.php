@php
    $previousBookings = $patient->bookings
        ->when(isset($exceptBookingId), fn ($bookings) => $bookings->where('id', '!=', $exceptBookingId))
        ->sortByDesc('booking_date');
@endphp
<div class="d-flex flex-wrap gap-2">
    @forelse ($patient->contacts as $contact)
        <span class="badge bg-primary-subtle text-primary">{{ $contact->phone }} ({{ $contact->label->label() }})</span>
    @empty
        <span class="text-muted">لا يوجد رقم موبايل.</span>
    @endforelse
</div>
<h6 class="mb-0">الحجوزات السابقة</h6>
@forelse ($previousBookings as $previousBooking)
    <div>
        <p class="mb-1">
            {{ $previousBooking->booking_date->toDateString() }}
            — {{ $previousBooking->visit_type->label() }}
            — {{ $previousBooking->status->label() }}
            @if ($previousBooking->clinic)
                — {{ $previousBooking->clinic->localizedName() }}
            @endif
        </p>
        @include('livewire.desk.partials.booking-request', ['booking' => $previousBooking])
    </div>
@empty
    <p class="text-muted mb-0">لا توجد حجوزات سابقة.</p>
@endforelse
