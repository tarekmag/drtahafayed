<?php

namespace App\Services\Desk;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\VisitType;
use App\Mail\NewBookingMail;
use App\Models\Booking;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\User;
use App\Support\Authorization\Permissions;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class BookingService
{
    public function __construct(private AuditLogger $audit) {}

    public function create(
        Patient $patient,
        Clinic $clinic,
        CarbonInterface|string $date,
        BookingSource $source,
        ?string $notes,
        ?User $actor,
        VisitType $visitType = VisitType::Examination,
    ): Booking {
        if ($actor !== null && ! $actor->can(Permissions::BookingsCreate)) {
            throw new AuthorizationException;
        }

        $day = Carbon::parse($date)->startOfDay();
        $this->assertClinicOpen($clinic, $day);
        $this->assertNoActiveDuplicate($patient, $clinic, $day);

        $booking = DB::transaction(function () use ($patient, $clinic, $day, $source, $notes, $actor, $visitType): Booking {
            $booking = Booking::query()->create([
                'patient_id' => $patient->id,
                'clinic_id' => $clinic->id,
                'booking_date' => $day->toDateString(),
                'source' => $source,
                'visit_type' => $visitType,
                'status' => $this->initialStatus($source),
                'notes' => $this->blankToNull($notes),
                'created_by' => $actor?->id,
            ]);

            $this->audit->record($actor, 'booking.created', $booking, [
                'after' => $this->snapshot($booking),
            ]);

            return $booking;
        });

        $this->notifyDesk($booking);

        return $booking;
    }

    public function update(
        Booking $booking,
        Clinic $clinic,
        CarbonInterface|string $date,
        BookingSource $source,
        ?string $notes,
        User $actor,
    ): Booking {
        if (! $actor->can(Permissions::BookingsUpdate)) {
            throw new AuthorizationException;
        }

        if (! in_array($booking->status, [BookingStatus::New, BookingStatus::Confirmed], true)) {
            throw new DeskRuleException('status', 'لا يمكن تعديل الحجز بعد تسجيل الحضور.');
        }

        $day = Carbon::parse($date)->startOfDay();
        $this->assertClinicOpen($clinic, $day);
        $this->assertNoActiveDuplicate($booking->patient, $clinic, $day, $booking->id);

        return DB::transaction(function () use ($booking, $clinic, $day, $source, $notes, $actor): Booking {
            $before = $this->snapshot($booking);
            $booking->fill([
                'clinic_id' => $clinic->id,
                'booking_date' => $day->toDateString(),
                'source' => $source,
                'notes' => $this->blankToNull($notes),
            ])->save();

            $this->audit->record($actor, 'booking.updated', $booking, [
                'before' => $before,
                'after' => $this->snapshot($booking),
            ]);

            return $booking;
        });
    }

    public function confirm(Booking $booking, User $actor): Booking
    {
        if (! $actor->can(Permissions::BookingsUpdate)) {
            throw new AuthorizationException;
        }

        if ($booking->status !== BookingStatus::New) {
            throw new DeskRuleException('status', 'يمكن تأكيد الحجوزات الجديدة فقط.');
        }

        return $this->changeStatus($booking, BookingStatus::Confirmed, 'booking.updated', $actor);
    }

    public function cancel(Booking $booking, User $actor): Booking
    {
        if (! $actor->can(Permissions::BookingsCancel) && ! $actor->can(Permissions::ConsultationComplete)) {
            throw new AuthorizationException;
        }

        if (! in_array($booking->status, [BookingStatus::New, BookingStatus::Confirmed, BookingStatus::Arrived, BookingStatus::InConsultation], true)) {
            throw new DeskRuleException('status', 'لا يمكن إلغاء هذا الحجز.');
        }

        return $this->changeStatus($booking, BookingStatus::Cancelled, 'booking.cancelled', $actor);
    }

    public function delete(Booking $booking, User $actor): void
    {
        if (! $actor->can(Permissions::BookingsDelete)) {
            throw new AuthorizationException;
        }

        DB::transaction(function () use ($booking, $actor): void {
            $this->audit->record($actor, 'booking.deleted', $booking, [
                'before' => $this->snapshot($booking),
            ]);

            $booking->delete();
        });
    }

    public function markNoShow(Booking $booking, User $actor): Booking
    {
        if (! $actor->can(Permissions::BookingsUpdate)) {
            throw new AuthorizationException;
        }

        if (! in_array($booking->status, [BookingStatus::New, BookingStatus::Confirmed], true)) {
            throw new DeskRuleException('status', 'لا يمكن تسجيل عدم الحضور بعد وصول المريض.');
        }

        return $this->changeStatus($booking, BookingStatus::NoShow, 'booking.updated', $actor);
    }

    private function changeStatus(Booking $booking, BookingStatus $status, string $action, User $actor): Booking
    {
        return DB::transaction(function () use ($booking, $status, $action, $actor): Booking {
            $before = $this->snapshot($booking);
            $booking->status = $status;
            $booking->save();

            $this->audit->record($actor, $action, $booking, [
                'before' => $before,
                'after' => $this->snapshot($booking),
            ]);

            return $booking;
        });
    }

    private function initialStatus(BookingSource $source): BookingStatus
    {
        return $source === BookingSource::WalkIn
            ? BookingStatus::Confirmed
            : BookingStatus::New;
    }

    private function assertClinicOpen(Clinic $clinic, CarbonInterface $day): void
    {
        if (! $clinic->is_active) {
            throw new DeskRuleException('booking_date', 'العيادة لا تعمل في هذا اليوم.');
        }

        if (($clinic->days ?? []) === []) {
            return;
        }

        if (! $clinic->isOpenOn($day)) {
            throw new DeskRuleException('booking_date', 'العيادة لا تعمل في هذا اليوم.');
        }
    }

    private function assertNoActiveDuplicate(Patient $patient, Clinic $clinic, CarbonInterface $day, ?int $ignoreId = null): void
    {
        $exists = Booking::query()
            ->where('patient_id', $patient->id)
            ->where('clinic_id', $clinic->id)
            ->whereDate('booking_date', $day->toDateString())
            ->whereNotNull('active_slot')
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($exists) {
            throw new DeskRuleException('patient', 'يوجد حجز نشط لهذا المريض في نفس العيادة ونفس اليوم. الإلغاء فقط هو الذي يسمح بحجز جديد.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Booking $booking): array
    {
        return [
            'patient_id' => $booking->patient_id,
            'clinic_id' => $booking->clinic_id,
            'booking_date' => $booking->booking_date?->toDateString(),
            'source' => $booking->source?->value,
            'visit_type' => $booking->visit_type?->value,
            'status' => $booking->status?->value,
            'notes' => $booking->notes,
            'queue_number' => $booking->queue_number,
            'sort_order' => $booking->sort_order,
        ];
    }

    private function notifyDesk(Booking $booking): void
    {
        if ($booking->created_by === null) {
            return;
        }

        $inboxes = collect(config('clinic.booking_emails', [config('clinic.email')]))
            ->map(fn (mixed $email): string => trim((string) $email))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($inboxes === []) {
            return;
        }

        try {
            $booking->loadMissing('patient.contacts', 'clinic');
            Mail::to($inboxes)->send(new NewBookingMail($booking));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function blankToNull(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
