<?php

namespace App\Services\Desk;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\QueueDay;
use App\Models\User;
use App\Support\Authorization\Permissions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class ConsultationService
{
    public function __construct(private AuditLogger $audit) {}

    public function start(Booking $booking, User $actor): Booking
    {
        if (! $actor->can(Permissions::ConsultationStart)) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($booking, $actor): Booking {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($booking->status !== BookingStatus::Arrived) {
                throw new DeskRuleException('status', 'بدء الكشف متاح للمريض المنتظر فقط.');
            }

            QueueDay::query()
                ->where('clinic_id', $booking->clinic_id)
                ->whereDate('queue_date', $booking->booking_date->toDateString())
                ->lockForUpdate()
                ->first();

            $open = Booking::query()
                ->where('clinic_id', $booking->clinic_id)
                ->whereDate('booking_date', $booking->booking_date->toDateString())
                ->where('status', BookingStatus::InConsultation)
                ->lockForUpdate()
                ->exists();

            if ($open) {
                throw new DeskRuleException('status', 'يوجد مريض داخل الكشف بالفعل.');
            }

            $booking->status = BookingStatus::InConsultation;
            $booking->save();

            $this->audit->record($actor, 'consultation.started', $booking, [
                'queue_number' => $booking->queue_number,
            ]);

            return $booking;
        });
    }

    public function complete(Booking $booking, User $actor): Booking
    {
        if (! $actor->can(Permissions::ConsultationComplete)) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($booking, $actor): Booking {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! in_array($booking->status, [BookingStatus::Arrived, BookingStatus::InConsultation], true)) {
                throw new DeskRuleException('status', 'إنهاء الكشف متاح للمريض المنتظر.');
            }

            $booking->status = BookingStatus::Completed;
            $booking->save();

            $this->audit->record($actor, 'consultation.completed', $booking, [
                'queue_number' => $booking->queue_number,
            ]);

            return $booking;
        });
    }

    public function toggleUltrasound(Booking $booking, User $actor): Booking
    {
        if (! $actor->can(Permissions::ConsultationComplete)) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($booking, $actor): Booking {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! in_array($booking->status, [BookingStatus::Arrived, BookingStatus::InConsultation], true)) {
                throw new DeskRuleException('status', 'تعليم السونار متاح للمريض الموجود على شاشة الدكتور.');
            }

            $booking->had_ultrasound = ! $booking->had_ultrasound;
            $booking->save();

            $this->audit->record($actor, 'consultation.ultrasound', $booking, [
                'had_ultrasound' => $booking->had_ultrasound,
                'queue_number' => $booking->queue_number,
            ]);

            return $booking;
        });
    }
}
