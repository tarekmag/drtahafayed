<?php

namespace App\Enums;

use App\Models\User;
use App\Support\Authorization\Permissions;

enum DeskLanding: string
{
    case Dashboard = 'dashboard';
    case Bookings = 'bookings';
    case Patients = 'patients';
    case Queue = 'queue';
    case Doctor = 'doctor';
    case Reports = 'reports';
    case Profile = 'profile';

    public function label(): string
    {
        return match ($this) {
            self::Dashboard => 'لوحة اليوم',
            self::Bookings => 'الحجوزات',
            self::Patients => 'المرضى',
            self::Queue => 'الانتظار',
            self::Doctor => 'شاشة الدكتور',
            self::Reports => 'التقارير',
            self::Profile => 'حسابي',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Dashboard => 'أرقام الحجوزات والملخص. الصفحة دي هي اللي بتظهر الأعداد.',
            self::Bookings => 'قائمة الحجوزات ورسالة المريض، من غير أرقام الملخص.',
            self::Patients => 'ملفات المرضى وزياراتهم.',
            self::Queue => 'ترتيب الوصول في العيادة.',
            self::Doctor => 'الكشف الحالي والمرضى المنتظرين.',
            self::Reports => 'ملخص الفترة وتنزيل إكسل.',
            self::Profile => 'الاسم وكلمة المرور.',
        };
    }

    public function routeName(): string
    {
        return match ($this) {
            self::Dashboard => 'desk.home',
            self::Bookings => 'desk.bookings',
            self::Patients => 'desk.patients',
            self::Queue => 'desk.queue',
            self::Doctor => 'desk.doctor',
            self::Reports => 'desk.reports',
            self::Profile => 'desk.profile',
        };
    }

    public function permission(): ?string
    {
        return match ($this) {
            self::Dashboard, self::Profile => null,
            self::Bookings => Permissions::BookingsView,
            self::Patients => Permissions::PatientsView,
            self::Queue, self::Doctor => Permissions::QueueView,
            self::Reports => Permissions::ReportsView,
        };
    }

    /**
     * @param  list<string>  $permissions
     */
    public function allowedBy(array $permissions): bool
    {
        $permission = $this->permission();

        if ($permission === null) {
            return in_array(Permissions::DeskAccess, $permissions, true);
        }

        return in_array($permission, $permissions, true);
    }

    public function allowedFor(?User $user): bool
    {
        if ($user === null || ! $user->can(Permissions::DeskAccess)) {
            return false;
        }

        $permission = $this->permission();

        return $permission === null || $user->can($permission);
    }

    public static function for(?User $user): self
    {
        $stored = self::tryFrom((string) $user?->roles->first()?->landing_page);

        if ($stored !== null && $stored->allowedFor($user)) {
            return $stored;
        }

        foreach (self::cases() as $case) {
            if ($case !== self::Dashboard && $case->allowedFor($user)) {
                return $case;
            }
        }

        return self::Dashboard;
    }
}
