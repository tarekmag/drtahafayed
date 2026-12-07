<?php

namespace App\Enums;

enum ContactLabel: string
{
    case Self = 'self';
    case Family = 'family';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Self => 'المريض',
            self::Family => 'أحد الأسرة',
            self::Other => 'أخرى',
        };
    }
}
