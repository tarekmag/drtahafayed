<?php

namespace App\Livewire\Desk;

use App\Enums\QueuePriorityReason;
use App\Models\Booking;
use App\Services\Desk\QueueService;
use Illuminate\Validation\Rule;

trait ReordersQueue
{
    /** @var array<int, string> */
    public array $reasons = [];

    /** @var array<int, string> */
    public array $notes = [];

    public function move(int $bookingId, int $direction, QueueService $queue): void
    {
        $booking = Booking::query()->findOrFail($bookingId);
        $this->authorize('reorder', $booking);
        $this->reasons[$bookingId] ??= QueuePriorityReason::Emergency->value;

        $this->validate([
            "reasons.{$bookingId}" => ['required', Rule::enum(QueuePriorityReason::class)],
            "notes.{$bookingId}" => ['nullable', 'string', 'max:500'],
        ]);

        $this->runDesk(fn () => $queue->move(
            $booking,
            $direction,
            QueuePriorityReason::from($this->reasons[$bookingId]),
            $this->notes[$bookingId] ?? null,
            auth()->user(),
        ));
    }
}
