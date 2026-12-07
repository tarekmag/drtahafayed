<x-mail::message>
# New clinic booking

**Name:** {{ $booking->patient->name }}

**Phone:** {{ $booking->patient->contacts->pluck('phone')->filter()->join(', ') }}

**Clinic:** {{ $booking->clinic->localizedName() }}

**Date:** {{ $booking->booking_date->toDateString() }}

@if ($booking->notes)
**Message:**

{{ $booking->notes }}
@endif
</x-mail::message>
