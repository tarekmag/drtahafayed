<x-mail::message>
# حجز جديد

**المريض:** {{ $booking->patient->name }}

**الموبايل:** {{ $booking->patient->contacts->pluck('phone')->filter()->join('، ') ?: 'بدون موبايل' }}

**العيادة:** {{ $booking->clinic->localizedName('ar') }}

**النوع:** {{ $booking->visit_type->label() }}

**التاريخ:** {{ $booking->booking_date->toDateString() }}

**المصدر:** {{ $booking->source->label() }}

@if ($booking->notes)
**ملاحظات:**

{{ $booking->notes }}
@endif
</x-mail::message>
