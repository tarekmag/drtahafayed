<?php

namespace App\Enums;

enum QueuePriorityReason: string
{
    case Emergency = 'emergency';
    case DoctorRequest = 'doctor_request';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Emergency => 'حالة طارئة',
            self::DoctorRequest => 'طلب الدكتور',
            self::Other => 'سبب آخر',
        };
    }
}
