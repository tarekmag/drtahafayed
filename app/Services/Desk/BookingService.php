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
use App\Support\BookingInbox;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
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
        ?string $clientToken = null,
    ): Booking {
        if ($actor !== null && ! $actor->can(Permissions::BookingsCreate)) {
            throw new AuthorizationException;
        }

        $token = $this->blankToNull($clientToken);
        $existing = $this->findByClientToken($token);

        if ($existing !== null) {
            return $existing;
        }

        $day = Carbon::parse($date)->startOfDay();
        $this->assertClinicOpen($clinic, $day);
        $this->assertNoActiveDuplicate($patient, $clinic, $day);

        try {
            $booking = DB::transaction(function () use ($patient, $clinic, $day, $source, $notes, $actor, $visitType, $token): Booking {
                $booking = Booking::query()->create([
                    'patient_id' => $patient->id,
                    'clinic_id' => $clinic->id,
                    'booking_date' => $day->toDateString(),
                    'source' => $source,
                    'visit_type' => $visitType,
                    'status' => $this->initialStatus($source),
                    'notes' => $this->blankToNull($notes),
                    'created_by' => $actor?->id,
                    'client_token' => $token,
                ]);

                $this->audit->record($actor, 'booking.created', $booking, [
                    'after' => $this->snapshot($booking),
                ]);

                return $booking;
            });
        } catch (UniqueConstraintViolationException $exception) {
            $existing = $this->findByClientToken($token);

            if ($existing !== null) {
                return $existing;
            }

            throw $exception;
        }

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
        ?VisitType $visitType = null,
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

        return DB::transaction(function () use ($booking, $clinic, $day, $source, $notes, $actor, $visitType): Booking {
            $before = $this->snapshot($booking);
            $booking->fill([
                'clinic_id' => $clinic->id,
                'booking_date' => $day->toDateString(),
                'source' => $source,
                'notes' => $this->blankToNull($notes),
                'visit_type' => $visitType ?? $booking->visit_type,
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

        $booking->loadMissing('patient.contacts', 'clinic');

        foreach (BookingInbox::addresses() as $inbox) {
            try {
                Mail::to($inbox)->send(new NewBookingMail($booking));
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }

    private function findByClientToken(?string $token): ?Booking
    {
        if ($token === null) {
            return null;
        }

        return Booking::query()->where('client_token', $token)->first();
    }

    private function blankToNull(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
