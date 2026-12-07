<?php

namespace App\Enums;

enum RoleName: string
{
    case Admin = 'Admin';
    case Secretary = 'Secretary';
    case Doctor = 'Doctor';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'مدير النظام',
            self::Secretary => 'السكرتيرة',
            self::Doctor => 'الدكتور',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Admin => 'يدير الموقع والمستخدمين، ويدخل شاشة الحجوزات بكل الصلاحيات.',
            self::Secretary => 'تسجّل الحجوزات، تستقبل المريض، وترتّب الانتظار.',
            self::Doctor => 'يشوف المرضى بالترتيب، يبدأ الكشف وينهِيه، ويكتب ملاحظة الكشف.',
        };
    }

    public static function isSystem(string $name): bool
    {
        return self::tryFrom($name) !== null;
    }

    public static function labelFor(string $name): string
    {
        return self::tryFrom($name)?->label() ?? $name;
    }

    public static function descriptionFor(string $name): string
    {
        return self::tryFrom($name)?->description() ?? 'دور مخصص. اختر الصلاحيات التي يحتاجها فقط.';
    }
}
