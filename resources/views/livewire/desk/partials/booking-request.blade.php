@if (filled($booking->notes))
    <div class="visit-note mt-2">
        <span class="text-muted">رسالة المريض</span>
        <div>{{ $booking->notes }}</div>
    </div>
@endif
