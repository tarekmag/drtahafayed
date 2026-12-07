<?php

namespace App\Services\Desk;

use App\Enums\BookingStatus;
use App\Enums\QueuePriorityReason;
use App\Models\Booking;
use App\Models\QueueDay;
use App\Models\User;
use App\Support\Authorization\Permissions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class QueueService
{
    public function __construct(private AuditLogger $audit) {}

    public function arrive(Booking $booking, User $actor): Booking
    {
        if (! $actor->can(Permissions::QueueArrive)) {
            throw new AuthorizationException;
        }

        if (! in_array($booking->status, [BookingStatus::New, BookingStatus::Confirmed], true)) {
            throw new DeskRuleException('status', 'لا يمكن تسجيل الوصول لهذه الحالة.');
        }

        return DB::transaction(function () use ($booking, $actor): Booking {
            $day = $this->lockDay($booking->clinic_id, $booking->booking_date->toDateString());
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($booking->queue_number !== null) {
                return $booking;
            }
            $day->last_queue_number++;
            $day->last_sort_order++;
            $day->save();

            $booking->queue_number = $day->last_queue_number;
            $booking->sort_order = $day->last_sort_order;
            $booking->arrived_at = now();
            $booking->status = BookingStatus::Arrived;
            $booking->save();

            $this->audit->record($actor, 'queue.arrived', $booking, [
                'after' => [
                    'queue_number' => $booking->queue_number,
                    'sort_order' => $booking->sort_order,
                    'arrived_at' => $booking->arrived_at?->toDateTimeString(),
                ],
            ]);

            return $booking;
        });
    }

    public function move(Booking $booking, int $direction, QueuePriorityReason $reason, ?string $note, User $actor): void
    {
        if (! $actor->can(Permissions::QueueReorder)) {
            throw new AuthorizationException;
        }

        if ($direction === 0) {
            throw new DeskRuleException('sort_order', 'اتجاه الترتيب غير صالح.');
        }

        DB::transaction(function () use ($booking, $direction, $reason, $note, $actor): void {
            $this->lockDay($booking->clinic_id, $booking->booking_date->toDateString());
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            $this->assertWaiting($booking);

            $waiting = $this->waiting($booking);
            $index = $waiting->search(fn (Booking $row): bool => $row->id === $booking->id);

            if ($index === false) {
                throw new DeskRuleException('status', 'المريض ليس ضمن قائمة الانتظار.');
            }

            $target = $index + ($direction < 0 ? -1 : 1);

            if ($target < 0 || $target >= $waiting->count()) {
                throw new DeskRuleException('sort_order', 'لا يمكن تحريك المريض خارج القائمة.');
            }

            $items = $waiting->values()->all();
            $item = $items[$index];
            array_splice($items, $index, 1);
            array_splice($items, $target, 0, [$item]);

            $this->writeOrder($booking, collect($items), $reason, $note, $actor, (int) $index + 1, $target + 1);
        });
    }

    private function assertWaiting(Booking $booking): void
    {
        if ($booking->status !== BookingStatus::Arrived) {
            throw new DeskRuleException('status', 'لا يمكن تغيير ترتيب مريض داخل الكشف أو أنهى الزيارة أو لم يصل بعد.');
        }
    }

    /**
     * @return Collection<int, Booking>
     */
    private function waiting(Booking $booking): Collection
    {
        return Booking::query()
            ->where('clinic_id', $booking->clinic_id)
            ->whereDate('booking_date', $booking->booking_date->toDateString())
            ->where('status', BookingStatus::Arrived)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    /**
     * @param  Collection<int, Booking>  $waiting
     */
    private function writeOrder(
        Booking $moved,
        Collection $waiting,
        QueuePriorityReason $reason,
        ?string $note,
        User $actor,
        int $fromPosition,
        int $toPosition,
    ): void {
        $date = $moved->booking_date->toDateString();
        $frozen = Booking::query()
            ->where('clinic_id', $moved->clinic_id)
            ->whereDate('booking_date', $date)
            ->where('status', '!=', BookingStatus::Arrived->value)
            ->whereNotNull('sort_order')
            ->pluck('sort_order');

        Booking::query()->whereIn('id', $waiting->pluck('id'))->update(['sort_order' => null]);

        $next = 1;

        foreach ($waiting as $row) {
            while ($frozen->contains($next)) {
                $next++;
            }

            $row->sort_order = $next;
            $row->save();
            $next++;
        }

        $moved->refresh();
        $moved->priority_reason = $reason;
        $moved->priority_note = $this->blankToNull($note);
        $moved->save();

        $day = $this->lockDay($moved->clinic_id, $date);
        $day->last_sort_order = (int) Booking::query()
            ->where('clinic_id', $moved->clinic_id)
            ->whereDate('booking_date', $date)
            ->max('sort_order');
        $day->save();

        $this->audit->record($actor, 'queue.reordered', $moved, [
            'from_position' => $fromPosition,
            'to_position' => $toPosition,
            'reason' => $reason->value,
            'note' => $moved->priority_note,
            'queue_number' => $moved->queue_number,
            'sort_order' => $moved->sort_order,
        ]);
    }

    private function lockDay(int $clinicId, string $date): QueueDay
    {
        QueueDay::query()->insertOrIgnore([
            'clinic_id' => $clinicId,
            'queue_date' => $date,
            'last_queue_number' => 0,
            'last_sort_order' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $day = QueueDay::query()
            ->where('clinic_id', $clinicId)
            ->whereDate('queue_date', $date)
            ->lockForUpdate()
            ->first();

        if ($day === null) {
            throw new DeskRuleException('queue', 'تعذر قفل عداد الدور.');
        }

        return $day;
    }

    private function blankToNull(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
