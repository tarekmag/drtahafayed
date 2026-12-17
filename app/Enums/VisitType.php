<?php

namespace App\Enums;

enum VisitType: string
{
    case Examination = 'examination';
    case Consultation = 'consultation';
    case FollowUp = 'follow_up';
    case Surgery = 'surgery';

    public function label(): string
    {
        return match ($this) {
            self::Examination => 'كشف',
            self::Consultation => 'استشارة',
            self::FollowUp => 'متابعة',
            self::Surgery => 'عملية',
        };
    }

    public function heading(): string
    {
        return match ($this) {
            self::Examination => 'حجز كشف',
            self::Consultation => 'حجز استشارة',
            self::FollowUp => 'حجز متابعة',
            self::Surgery => 'حجز عملية',
        };
    }
}
