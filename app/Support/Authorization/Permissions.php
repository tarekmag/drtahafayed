<?php

namespace App\Support\Authorization;

final class Permissions
{
    public const AccessBackend = 'access backend';

    public const UsersView = 'users.view';

    public const UsersCreate = 'users.create';

    public const UsersUpdate = 'users.update';

    public const RolesView = 'roles.view';

    public const RolesUpdate = 'roles.update';

    public const DeskAccess = 'desk.access';

    public const BookingsView = 'bookings.view';

    public const BookingsCreate = 'bookings.create';

    public const BookingsUpdate = 'bookings.update';

    public const BookingsCancel = 'bookings.cancel';

    public const BookingsDelete = 'bookings.delete';

    public const PatientsView = 'patients.view';

    public const PatientsCreate = 'patients.create';

    public const PatientsUpdate = 'patients.update';

    public const PatientsDelete = 'patients.delete';

    public const PatientFilesManage = 'patient_files.manage';

    public const NotesAdministrativeView = 'notes.administrative.view';

    public const NotesAdministrativeManage = 'notes.administrative.manage';

    public const NotesClinicalView = 'notes.clinical.view';

    public const NotesClinicalManage = 'notes.clinical.manage';

    public const QueueView = 'queue.view';

    public const QueueArrive = 'queue.arrive';

    public const QueueReorder = 'queue.reorder';

    public const ConsultationStart = 'consultation.start';

    public const ConsultationComplete = 'consultation.complete';

    public const ReportsView = 'reports.view';

    public const ReportsExport = 'reports.export';

    public const ProfileUpdate = 'profile.update';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::AccessBackend,
            self::UsersView,
            self::UsersCreate,
            self::UsersUpdate,
            self::RolesView,
            self::RolesUpdate,
            self::DeskAccess,
            self::BookingsView,
            self::BookingsCreate,
            self::BookingsUpdate,
            self::BookingsCancel,
            self::BookingsDelete,
            self::PatientsView,
            self::PatientsCreate,
            self::PatientsUpdate,
            self::PatientsDelete,
            self::PatientFilesManage,
            self::NotesAdministrativeView,
            self::NotesAdministrativeManage,
            self::NotesClinicalView,
            self::NotesClinicalManage,
            self::QueueView,
            self::QueueArrive,
            self::QueueReorder,
            self::ConsultationStart,
            self::ConsultationComplete,
            self::ReportsView,
            self::ReportsExport,
            self::ProfileUpdate,
        ];
    }

    /**
     * @return list<string>
     */
    public static function secretary(): array
    {
        return [
            self::DeskAccess,
            self::BookingsView,
            self::BookingsCreate,
            self::BookingsUpdate,
            self::BookingsCancel,
            self::BookingsDelete,
            self::PatientsView,
            self::PatientsCreate,
            self::PatientsUpdate,
            self::PatientsDelete,
            self::PatientFilesManage,
            self::NotesAdministrativeView,
            self::NotesAdministrativeManage,
            self::QueueView,
            self::QueueArrive,
            self::QueueReorder,
            self::ProfileUpdate,
        ];
    }

    /**
     * @return list<array{title: string, items: list<array{0: string, 1: string, 2: string}>}>
     */
    public static function groups(): array
    {
        return [
            [
                'title' => 'الدخول',
                'items' => [
                    [self::DeskAccess, 'دخول شاشة الحجوزات', 'يفتح صفحات الحجوزات والانتظار والكشف'],
                    [self::AccessBackend, 'دخول لوحة الموقع', 'يفتح إدارة الموقع والمستخدمين'],
                    [self::ProfileUpdate, 'تعديل الحساب', 'يغيّر الاسم وكلمة المرور'],
                ],
            ],
            [
                'title' => 'المستخدمون والصلاحيات',
                'items' => [
                    [self::UsersView, 'رؤية المستخدمين', 'يعرض حسابات السكرتيرة والدكتور'],
                    [self::UsersCreate, 'إضافة مستخدم', 'ينشئ حسابًا جديدًا'],
                    [self::UsersUpdate, 'تعديل المستخدمين', 'يعدّل الحساب أو يغيّر الدور'],
                    [self::RolesView, 'رؤية الأدوار', 'يفتح صفحة الصلاحيات'],
                    [self::RolesUpdate, 'تعديل الصلاحيات', 'يحفظ التغييرات على الأدوار'],
                ],
            ],
            [
                'title' => 'الحجوزات',
                'items' => [
                    [self::BookingsView, 'رؤية الحجوزات', 'يفتح قائمة الحجوزات ورسالة المريض'],
                    [self::BookingsCreate, 'إضافة حجز', 'يسجّل حجزًا جديدًا من العيادة'],
                    [self::BookingsUpdate, 'تعديل الحجز', 'يغيّر بيانات حجز قائم'],
                    [self::BookingsCancel, 'إلغاء الحجز', 'يلغي الحجز أو يسجّل عدم الحضور'],
                    [self::BookingsDelete, 'حذف الحجز', 'يحذف الحجز نهائياً من القائمة'],
                ],
            ],
            [
                'title' => 'المرضى',
                'items' => [
                    [self::PatientsView, 'رؤية المرضى', 'يفتح ملف المريض وزياراته السابقة'],
                    [self::PatientsCreate, 'إضافة مريض', 'يسجّل مريضًا جديدًا'],
                    [self::PatientsUpdate, 'تعديل المريض', 'يصحّح الاسم أو رقم الهاتف'],
                    [self::PatientsDelete, 'حذف المريض', 'يحذف مريضًا ليس له أي حجز'],
                    [self::PatientFilesManage, 'ملفات المريض', 'يرفع روشته أو صورة ويطّلع عليها'],
                ],
            ],
            [
                'title' => 'الملاحظات',
                'items' => [
                    [self::NotesAdministrativeView, 'قراءة ملاحظات السكرتيرة', 'يشوف الملاحظات الإدارية'],
                    [self::NotesAdministrativeManage, 'كتابة ملاحظات السكرتيرة', 'يضيف ملاحظة إدارية على المريض'],
                    [self::NotesClinicalView, 'قراءة ملاحظة الكشف', 'يشوف ما كتبه الدكتور أثناء الكشف'],
                    [self::NotesClinicalManage, 'كتابة ملاحظة الكشف', 'يسجّل ملاحظة طبية على الزيارة'],
                ],
            ],
            [
                'title' => 'الانتظار والكشف',
                'items' => [
                    [self::QueueView, 'رؤية الانتظار', 'يفتح قائمة الانتظار وشاشة الدكتور'],
                    [self::QueueArrive, 'تسجيل الوصول', 'ينقل الحجز إلى الانتظار عند حضور المريض'],
                    [self::QueueReorder, 'تغيير الترتيب', 'يقدّم دورًا أو يؤخّره مع ذكر السبب'],
                    [self::ConsultationStart, 'بدء الكشف', 'يدخل المريض إلى الكشف'],
                    [self::ConsultationComplete, 'إنهاء الكشف', 'يقفل الزيارة الحالية'],
                ],
            ],
            [
                'title' => 'التقارير',
                'items' => [
                    [self::ReportsView, 'رؤية التقارير', 'يفتح ملخص الحجوزات'],
                    [self::ReportsExport, 'تنزيل إكسل', 'ينزّل التقرير ملف إكسل'],
                ],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function doctor(): array
    {
        return [
            self::DeskAccess,
            self::BookingsView,
            self::PatientsView,
            self::PatientFilesManage,
            self::NotesAdministrativeView,
            self::NotesClinicalView,
            self::NotesClinicalManage,
            self::QueueView,
            self::ConsultationStart,
            self::ConsultationComplete,
            self::ProfileUpdate,
        ];
    }
}
