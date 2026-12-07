<?php

namespace App\Enums;

enum BookingStatus: string
{
    case New = 'new';
    case Confirmed = 'confirmed';
    case Arrived = 'arrived';
    case InConsultation = 'in_consultation';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    public function blocksAnotherBooking(): bool
    {
        return $this !== self::Cancelled;
    }

    public function label(): string
    {
        return match ($this) {
            self::New => 'جديد',
            self::Confirmed => 'مؤكد',
            self::Arrived => 'في الانتظار',
            self::InConsultation => 'داخل الكشف',
            self::Completed => 'اكتمل',
            self::Cancelled => 'ملغي',
            self::NoShow => 'لم يحضر',
        };
    }
}
