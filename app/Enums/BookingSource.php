<?php

namespace App\Enums;

enum BookingSource: string
{
    case Website = 'website';
    case Phone = 'phone';
    case WhatsApp = 'whatsapp';
    case WalkIn = 'walk_in';
    case Advertisement = 'advertisement';

    public function label(): string
    {
        return match ($this) {
            self::Website => 'الموقع',
            self::Phone => 'مكالمة',
            self::WhatsApp => 'واتساب',
            self::WalkIn => 'حضور مباشر',
            self::Advertisement => 'إعلان',
        };
    }
}
