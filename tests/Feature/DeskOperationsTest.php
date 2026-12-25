<?php

namespace Tests\Feature;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\ContactLabel;
use App\Enums\NoteKind;
use App\Enums\QueuePriorityReason;
use App\Enums\RoleName;
use App\Enums\VisitType;
use App\Livewire\Desk\BookingsPage;
use App\Livewire\Desk\DoctorScreen;
use App\Livewire\Desk\PatientIdentity;
use App\Livewire\Desk\PatientsPage;
use App\Livewire\Desk\QueuePage;
use App\Livewire\Desk\ReportsPage;
use App\Mail\NewBookingMail;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\QueueDay;
use App\Services\Desk\BookingService;
use App\Services\Desk\ConsultationService;
use App\Services\Desk\DeskRuleException;
use App\Services\Desk\PatientNoteService;
use App\Services\Desk\PatientService;
use App\Services\Desk\QueueService;
use App\Support\BookingInbox;
use App\Support\Desk\CurrentClinic;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Concerns\InteractsWithDesk;
use Tests\TestCase;

class DeskOperationsTest extends TestCase
{
    use InteractsWithDesk, RefreshDatabase;

    public function test_search_shows_every_patient_who_shares_a_phone_before_a_new_record_is_created(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $patients = app(PatientService::class);
        $clinic = $this->clinic();
        $bookings = app(BookingService::class);

        $father = $patients->create('أحمد', '01000000001', ContactLabel::Self, $secretary);
        $bookings->create($father, $clinic, today(), BookingSource::Phone, null, $secretary);
        $son = $patients->create('يوسف', '01000000001', ContactLabel::Family, $secretary);

        $found = $patients->search('01000000001');

        $this->assertCount(2, $found);
        $this->assertEqualsCanonicalizing([$father->id, $son->id], $found->pluck('id')->all());
        $this->assertTrue($found->firstWhere('id', $father->id)->bookings->isNotEmpty());
    }

    public function test_a_patient_can_be_created_without_a_phone(): void
    {
        $patient = app(PatientService::class)->create('منى', null, ContactLabel::Self, $this->deskUser(RoleName::Secretary));

        $this->assertSame('منى', $patient->name);
        $this->assertCount(0, $patient->contacts);
    }

    public function test_only_cancellation_frees_the_same_clinic_day(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic();
        $patient = app(PatientService::class)->create('منى', null, ContactLabel::Self, $secretary);
        $bookings = app(BookingService::class);
        $booking = $bookings->create($patient, $clinic, today(), BookingSource::Phone, null, $secretary);

        $bookings->markNoShow($booking, $secretary);

        $this->expectException(DeskRuleException::class);
        $bookings->create($patient, $clinic, today(), BookingSource::WalkIn, null, $secretary);
    }

    public function test_a_completed_visit_still_blocks_another_booking(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $doctor = $this->deskUser(RoleName::Doctor);
        $clinic = $this->clinic();
        $patient = app(PatientService::class)->create('منى', '01000000002', ContactLabel::Self, $secretary);
        $bookings = app(BookingService::class);
        $booking = $bookings->create($patient, $clinic, today(), BookingSource::Phone, null, $secretary);
        app(QueueService::class)->arrive($booking, $secretary);
        $booking->refresh();
        app(ConsultationService::class)->start($booking, $doctor);
        app(ConsultationService::class)->complete($booking->refresh(), $doctor);

        $this->expectException(DeskRuleException::class);
        $bookings->create($patient, $clinic, today(), BookingSource::Phone, null, $secretary);
    }

    public function test_cancellation_allows_a_new_booking_on_the_same_day(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic();
        $patient = app(PatientService::class)->create('منى', null, ContactLabel::Self, $secretary);
        $bookings = app(BookingService::class);
        $booking = $bookings->create($patient, $clinic, today(), BookingSource::Phone, null, $secretary);
        $bookings->cancel($booking, $secretary);

        $replacement = $bookings->create($patient, $clinic, today(), BookingSource::Phone, null, $secretary);

        $this->assertSame(BookingStatus::New, $replacement->status);
        $this->assertSame(1, $replacement->active_slot);
        $this->assertNull($booking->refresh()->active_slot);
    }

    public function test_choosing_an_existing_patient_and_a_clinic_saves_the_booking(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic(['days' => []]);
        $patient = app(PatientService::class)->create('منى', '01011112222', ContactLabel::Self, $secretary);

        Livewire::actingAs($secretary)
            ->test(BookingsPage::class)
            ->set('patientName', 'منى')
            ->call('choosePatient', $patient->id)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('تم حفظ الحجز.');

        $this->assertTrue($patient->bookings()->where('clinic_id', $clinic->id)->exists());
    }

    public function test_a_clinic_closed_on_the_chosen_day_does_not_save(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic(['days' => [1, 2, 3, 4]]);
        $patient = app(PatientService::class)->create('منى', null, ContactLabel::Self, $secretary);

        Livewire::actingAs($secretary)
            ->test(BookingsPage::class)
            ->set('patientName', 'منى')
            ->call('choosePatient', $patient->id)
            ->set('bookingDate', '2026-12-13')
            ->call('save')
            ->assertSee('العيادة لا تعمل في هذا اليوم.');

        $this->assertFalse($patient->bookings()->exists());
    }

    public function test_a_walk_in_booking_is_confirmed_when_it_is_created(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic();
        $patient = app(PatientService::class)->create('منى', null, ContactLabel::Self, $secretary);

        $booking = app(BookingService::class)->create($patient, $clinic, today(), BookingSource::WalkIn, null, $secretary);

        $this->assertSame(BookingStatus::Confirmed, $booking->status);
    }

    public function test_the_first_arrival_on_an_empty_day_receives_queue_number_one(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic();
        $patient = app(PatientService::class)->create('منى', null, ContactLabel::Self, $secretary);
        $booking = app(BookingService::class)->create($patient, $clinic, today(), BookingSource::WalkIn, null, $secretary);

        $arrived = app(QueueService::class)->arrive($booking, $secretary);

        $this->assertSame(1, $arrived->queue_number);
        $this->assertSame(1, $arrived->sort_order);
        $this->assertDatabaseHas('queue_days', [
            'clinic_id' => $clinic->id,
            'last_queue_number' => 1,
            'last_sort_order' => 1,
        ]);
        $this->assertNotNull($arrived->arrived_at);
    }

    public function test_queue_numbers_stay_unique_for_the_clinic_day(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic();
        $service = app(BookingService::class);
        $queue = app(QueueService::class);
        $first = $queue->arrive($service->create(
            app(PatientService::class)->create('منى', null, ContactLabel::Self, $secretary),
            $clinic,
            today(),
            BookingSource::Phone,
            null,
            $secretary,
        ), $secretary);
        $second = $queue->arrive($service->create(
            app(PatientService::class)->create('يوسف', null, ContactLabel::Self, $secretary),
            $clinic,
            today(),
            BookingSource::Phone,
            null,
            $secretary,
        ), $secretary);

        $this->assertSame(2, $second->queue_number);
        $this->assertSame(1, QueueDay::query()->count());

        $this->expectException(UniqueConstraintViolationException::class);
        $second->queue_number = $first->queue_number;
        $second->save();
    }

    public function test_a_patient_inside_consultation_cannot_be_reordered(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $doctor = $this->deskUser(RoleName::Doctor);
        $clinic = $this->clinic();
        $bookings = app(BookingService::class);
        $queue = app(QueueService::class);
        $first = $queue->arrive($bookings->create(
            app(PatientService::class)->create('منى', null, ContactLabel::Self, $secretary),
            $clinic,
            today(),
            BookingSource::Phone,
            null,
            $secretary,
        ), $secretary);
        $queue->arrive($bookings->create(
            app(PatientService::class)->create('يوسف', null, ContactLabel::Self, $secretary),
            $clinic,
            today(),
            BookingSource::Phone,
            null,
            $secretary,
        ), $secretary);
        app(ConsultationService::class)->start($first, $doctor);

        $this->expectException(DeskRuleException::class);
        $queue->move($first->refresh(), 1, QueuePriorityReason::Emergency, 'طارئ', $secretary);
    }

    public function test_the_secretary_can_delete_a_booking_without_removing_its_note(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic();
        $patient = app(PatientService::class)->create('منى', null, ContactLabel::Self, $secretary);
        $booking = app(BookingService::class)->create($patient, $clinic, today(), BookingSource::Phone, null, $secretary);
        $note = app(PatientNoteService::class)->create($secretary, $patient, NoteKind::Administrative, 'ملاحظة الاستقبال', $booking);

        Livewire::actingAs($secretary)
            ->test(BookingsPage::class)
            ->call('toggle', $booking->id)
            ->assertSee('حذف')
            ->call('deleteBooking', $booking->id)
            ->assertSee('تم حذف الحجز.');

        $this->assertModelMissing($booking);
        $this->assertNull($note->refresh()->booking_id);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'booking.deleted',
            'subject_id' => $booking->id,
        ]);
    }

    public function test_a_doctor_cannot_delete_a_booking(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $doctor = $this->deskUser(RoleName::Doctor);
        $clinic = $this->clinic();
        $patient = app(PatientService::class)->create('منى', null, ContactLabel::Self, $secretary);
        $booking = app(BookingService::class)->create($patient, $clinic, today(), BookingSource::Phone, null, $secretary);

        Livewire::actingAs($doctor)
            ->test(BookingsPage::class)
            ->assertDontSee('حذف')
            ->call('deleteBooking', $booking->id)
            ->assertForbidden();

        $this->assertModelExists($booking);
    }

    public function test_a_doctor_cannot_create_a_booking_or_edit_an_administrative_note(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $doctor = $this->deskUser(RoleName::Doctor);
        $patient = app(PatientService::class)->create('منى', null, ContactLabel::Self, $secretary);
        $note = app(PatientNoteService::class)->create($secretary, $patient, NoteKind::Administrative, 'تأخر في المرة السابقة');

        $this->expectException(AuthorizationException::class);
        app(PatientNoteService::class)->update($doctor, $note, 'نص جديد', 'تصحيح');
    }

    public function test_a_secretary_cannot_read_clinical_notes(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $patient = app(PatientService::class)->create('منى', null, ContactLabel::Self, $secretary);

        $this->expectException(AuthorizationException::class);
        app(PatientNoteService::class)->clinicalNotes($secretary, $patient);
    }

    public function test_editing_a_clinical_note_stores_the_previous_text_reason_and_author(): void
    {
        $doctor = $this->deskUser(RoleName::Doctor);
        $patient = app(PatientService::class)->create('منى', null, ContactLabel::Self, null);
        $notes = app(PatientNoteService::class);
        $note = $notes->create($doctor, $patient, NoteKind::Clinical, 'النص الأول');

        $notes->update($doctor, $note, 'النص بعد التعديل', 'تصحيح التشخيص');

        $log = AuditLog::query()->where('action', 'note.updated')->first();

        $this->assertNotNull($log);
        $this->assertSame($doctor->id, $log->user_id);
        $this->assertSame('النص الأول', $log->properties['before_body']);
        $this->assertSame('النص بعد التعديل', $log->properties['after_body']);
        $this->assertSame('تصحيح التشخيص', $log->properties['reason']);
        $this->assertNotNull($log->created_at);
        $this->assertSame('النص بعد التعديل', $note->refresh()->body);
    }

    public function test_a_doctor_cannot_create_a_booking(): void
    {
        $doctor = $this->deskUser(RoleName::Doctor);
        $patient = app(PatientService::class)->create('منى', null, ContactLabel::Self, null);

        $this->expectException(AuthorizationException::class);
        app(BookingService::class)->create($patient, $this->clinic(), today(), BookingSource::Phone, null, $doctor);
    }

    public function test_the_doctor_screen_shows_how_long_the_patient_has_waited_and_the_reason_on_that_turn(): void
    {
        Carbon::setTestNow(now()->startOfMinute());
        $secretary = $this->deskUser(RoleName::Secretary);
        $doctor = $this->deskUser(RoleName::Doctor);
        $clinic = $this->clinic();
        $patient = app(PatientService::class)->create('منى', null, ContactLabel::Self, $secretary);
        $booking = app(QueueService::class)->arrive(
            app(BookingService::class)->create($patient, $clinic, today(), BookingSource::Phone, null, $secretary),
            $secretary,
        );
        $booking->arrived_at = now()->subMinutes(12);
        $booking->priority_reason = QueuePriorityReason::Emergency;
        $booking->priority_note = 'طفل';
        $booking->save();
        app(QueueService::class)->arrive(
            app(BookingService::class)->create(
                app(PatientService::class)->create('يوسف', null, ContactLabel::Self, $secretary),
                $clinic,
                today(),
                BookingSource::Phone,
                null,
                $secretary,
            ),
            $secretary,
        );

        Livewire::actingAs($doctor)
            ->test(DoctorScreen::class)
            ->call('toggle', $booking->id)
            ->assertSee('بقاله 12 دقيقة')
            ->assertSee('تم الكشف')
            ->assertDontSee('طفل')
            ->assertDontSee('سبب تغيير هذا الدور')
            ->assertDontSee('بدء الكشف')
            ->assertDontSee('إنهاء الكشف');

        Livewire::actingAs($secretary)
            ->test(QueuePage::class)
            ->call('toggle', $booking->id)
            ->assertSee('منى')
            ->assertSee('سبب تغيير هذا الدور')
            ->set('notes.'.$booking->id, 'تأخير للطفل')
            ->call('move', $booking->id, 1);

        $this->assertSame('تأخير للطفل', $booking->refresh()->priority_note);
    }

    public function test_booking_search_sits_above_the_table_and_after_the_form(): void
    {
        Livewire::actingAs($this->deskUser(RoleName::Secretary))
            ->test(BookingsPage::class)
            ->assertSeeInOrder(['حجز جديد', 'اسم المريض', 'بحث']);
    }

    public function test_the_website_booking_message_is_visible_to_the_secretary_and_the_doctor(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $doctor = $this->deskUser(RoleName::Doctor);
        $clinic = $this->clinic();
        $patient = app(PatientService::class)->create('سارة', '01099998888', ContactLabel::Self, null);
        $booking = app(BookingService::class)->create(
            $patient,
            $clinic,
            today(),
            BookingSource::Website,
            "استشارة عامة\nألم في الجانب الأيمن",
            null,
        );

        Livewire::actingAs($secretary)
            ->test(QueuePage::class)
            ->call('toggle', $booking->id)
            ->assertSee('ألم في الجانب الأيمن');

        Livewire::actingAs($secretary)
            ->test(BookingsPage::class)
            ->call('toggle', $booking->id)
            ->assertSee('ألم في الجانب الأيمن');

        Livewire::actingAs($secretary)
            ->test(PatientsPage::class)
            ->call('choose', $patient->id)
            ->assertSee('ألم في الجانب الأيمن');

        app(QueueService::class)->arrive($booking, $secretary);

        Livewire::actingAs($doctor)
            ->test(DoctorScreen::class)
            ->call('toggle', $booking->id)
            ->assertSee('ألم في الجانب الأيمن');
    }

    public function test_a_new_patient_is_saved_without_a_confirmation_checkbox(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $this->clinic();

        Livewire::actingAs($secretary)
            ->test(BookingsPage::class, ['type' => VisitType::Surgery->value])
            ->set('patientName', 'كمال')
            ->set('phone', '01033334444')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('تم حفظ الحجز.')
            ->assertDontSee('تأكيد إنشاء مريض جديد')
            ->assertSeeHtmlInOrder(['كمال', 'عملية', 'جديد']);

        $this->assertDatabaseHas('patients', ['name' => 'كمال']);
        $this->assertDatabaseHas('bookings', ['visit_type' => VisitType::Surgery->value]);
    }

    public function test_editing_a_booking_updates_the_date_source_and_notes(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic();
        $patient = app(PatientService::class)->create('منى', null, ContactLabel::Self, $secretary);
        $booking = app(BookingService::class)->create($patient, $clinic, today(), BookingSource::Phone, null, $secretary);

        Livewire::actingAs($secretary)
            ->test(BookingsPage::class)
            ->call('edit', $booking->id)
            ->set('editDate', today()->toDateString())
            ->set('editSource', BookingSource::WhatsApp->value)
            ->set('editNotes', 'تعديل الموعد')
            ->call('saveEdit')
            ->assertHasNoErrors()
            ->assertSet('editingId', null);

        $booking->refresh();
        $this->assertSame(BookingSource::WhatsApp, $booking->source);
        $this->assertSame('تعديل الموعد', $booking->notes);
        $this->assertSame('منى', $patient->refresh()->name);
    }

    public function test_the_doctor_finishes_a_waiting_patient_without_starting(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $doctor = $this->deskUser(RoleName::Doctor);
        $clinic = $this->clinic();
        $patient = app(PatientService::class)->create('منى', null, ContactLabel::Self, $secretary);
        $booking = app(QueueService::class)->arrive(
            app(BookingService::class)->create($patient, $clinic, today(), BookingSource::Phone, null, $secretary),
            $secretary,
        );

        $finished = app(ConsultationService::class)->complete($booking, $doctor);

        $this->assertSame(BookingStatus::Completed, $finished->status);
    }

    public function test_a_desk_booking_emails_the_clinic_and_a_website_booking_does_not_use_that_mail(): void
    {
        Mail::fake();
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic();
        $patient = app(PatientService::class)->create('منى', '01011112222', ContactLabel::Self, $secretary);

        app(BookingService::class)->create(
            $patient,
            $clinic,
            today(),
            BookingSource::Phone,
            'كشف صباحي',
            $secretary,
            VisitType::FollowUp,
        );

        foreach (BookingInbox::addresses() as $inbox) {
            Mail::assertSent(NewBookingMail::class, function (NewBookingMail $mail) use ($inbox): bool {
                return $mail->hasTo($inbox)
                    && count($mail->to) === 1
                    && $mail->booking->visit_type === VisitType::FollowUp;
            });
        }

        app(BookingService::class)->create(
            app(PatientService::class)->create('سارة', '01099998888', ContactLabel::Self, null),
            $clinic,
            today()->addDay(),
            BookingSource::Website,
            null,
            null,
        );

        Mail::assertSent(NewBookingMail::class, count(BookingInbox::addresses()));
    }

    public function test_bookings_follow_the_selected_clinic_and_visit_type(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic(['name' => ['ar' => 'العيادة الأولى', 'en' => 'First']]);
        $other = $this->clinic(['name' => ['ar' => 'العيادة الثانية', 'en' => 'Second']]);
        $service = app(BookingService::class);
        $patients = app(PatientService::class);

        $service->create(
            $patients->create('كمال', null, ContactLabel::Self, $secretary),
            $clinic,
            today(),
            BookingSource::Phone,
            null,
            $secretary,
            VisitType::Examination,
        );
        $service->create(
            $patients->create('هالة', null, ContactLabel::Self, $secretary),
            $clinic,
            today(),
            BookingSource::Phone,
            null,
            $secretary,
            VisitType::Consultation,
        );
        $service->create(
            $patients->create('ياسر', null, ContactLabel::Self, $secretary),
            $other,
            today(),
            BookingSource::Phone,
            null,
            $secretary,
            VisitType::Examination,
        );

        CurrentClinic::select($clinic->id);

        Livewire::actingAs($secretary)
            ->test(BookingsPage::class, ['type' => VisitType::Examination->value])
            ->assertSee('كمال')
            ->assertDontSee('هالة')
            ->assertDontSee('ياسر');
    }

    public function test_repeating_a_client_token_keeps_one_booking_and_one_email(): void
    {
        Mail::fake();
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic();
        $patient = app(PatientService::class)->create('منى', '01011112222', ContactLabel::Self, $secretary);
        $service = app(BookingService::class);
        $token = (string) Str::uuid();

        $first = $service->create(
            $patient,
            $clinic,
            today(),
            BookingSource::Phone,
            'كشف صباحي',
            $secretary,
            VisitType::Examination,
            $token,
        );
        $second = $service->create(
            $patient,
            $clinic,
            today(),
            BookingSource::Phone,
            'كشف صباحي',
            $secretary,
            VisitType::Examination,
            $token,
        );

        $this->assertTrue($first->is($second));
        $this->assertSame(1, Booking::query()->count());
        Mail::assertSent(NewBookingMail::class, count(BookingInbox::addresses()));
    }

    public function test_the_bookings_page_opens_on_the_next_clinic_working_day(): void
    {
        $this->travelTo('2026-12-18 09:00:00');
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic(['days' => [0, 1, 2, 3, 4]]);
        CurrentClinic::select($clinic->id);

        Livewire::actingAs($secretary)
            ->test(BookingsPage::class)
            ->assertSet('bookingDate', '2026-12-20')
            ->assertSet('filterDate', '2026-12-20');

        Livewire::actingAs($secretary)
            ->test(QueuePage::class)
            ->assertSet('date', '2026-12-20');

        Livewire::actingAs($this->deskUser(RoleName::Doctor))
            ->test(DoctorScreen::class)
            ->assertSet('date', '2026-12-20');
    }

    public function test_the_bookings_page_opens_on_today_when_the_clinic_works_today(): void
    {
        $this->travelTo('2026-12-20 09:00:00');
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic(['days' => [0, 1, 2, 3, 4]]);
        CurrentClinic::select($clinic->id);

        Livewire::actingAs($secretary)
            ->test(BookingsPage::class)
            ->assertSet('bookingDate', '2026-12-20')
            ->assertSet('filterDate', '2026-12-20');
    }

    public function test_the_bookings_list_shows_only_the_selected_day(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic();
        CurrentClinic::select($clinic->id);
        $patients = app(PatientService::class);
        $bookings = app(BookingService::class);
        $todayPatient = $patients->create('منى اليوم', null, ContactLabel::Self, $secretary);
        $laterPatient = $patients->create('سارة بكرة', null, ContactLabel::Self, $secretary);
        $bookings->create($todayPatient, $clinic, today(), BookingSource::Phone, null, $secretary);
        $bookings->create($laterPatient, $clinic, today()->addDay(), BookingSource::Phone, null, $secretary);

        Livewire::actingAs($secretary)
            ->test(BookingsPage::class)
            ->assertSee('منى اليوم')
            ->assertDontSee('سارة بكرة')
            ->set('filterDate', today()->addDay()->toDateString())
            ->assertSee('سارة بكرة')
            ->assertDontSee('منى اليوم');
    }

    public function test_the_dashboard_date_query_keeps_priority_over_the_clinic_day(): void
    {
        $this->travelTo('2026-12-18 09:00:00');
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic(['days' => [0, 1, 2, 3, 4]]);
        CurrentClinic::select($clinic->id);

        $this->actingAs($secretary)
            ->get(route('desk.bookings', ['date' => '2026-12-18']))
            ->assertOk()
            ->assertSee('2026-12-18');
    }

    public function test_the_secretary_can_correct_a_patient_name_and_phone_from_the_bookings_page(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic();
        CurrentClinic::select($clinic->id);
        $patient = app(PatientService::class)->create('منى', '01000000001', ContactLabel::Self, $secretary);
        $booking = app(BookingService::class)->create($patient, $clinic, today(), BookingSource::Phone, null, $secretary);

        Livewire::actingAs($secretary)
            ->test(BookingsPage::class)
            ->call('toggle', $booking->id)
            ->assertSee('تعديل بيانات المريض');

        Livewire::actingAs($secretary)
            ->test(PatientIdentity::class, ['patientId' => $patient->id])
            ->call('edit')
            ->set('name', 'منى أحمد')
            ->set('phone', '01055556666')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('تم حفظ بيانات المريض.');

        $this->assertSame('منى أحمد', $patient->refresh()->name);
        $this->assertTrue($patient->contacts()->where('phone', '01055556666')->where('is_primary', true)->exists());
    }

    public function test_the_patient_edit_icon_appears_on_the_queue_and_patients_pages(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic();
        CurrentClinic::select($clinic->id);
        $patient = app(PatientService::class)->create('منى', '01000000001', ContactLabel::Self, $secretary);
        $booking = app(BookingService::class)->create($patient, $clinic, today(), BookingSource::Phone, null, $secretary);

        Livewire::actingAs($secretary)
            ->test(QueuePage::class)
            ->call('toggle', $booking->id)
            ->assertSee('تعديل بيانات المريض');

        Livewire::actingAs($secretary)
            ->test(PatientsPage::class)
            ->set('search', 'منى')
            ->call('choose', $patient->id)
            ->assertSee('تعديل بيانات المريض');
    }

    public function test_the_doctor_sees_patient_details_without_the_edit_icon(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $doctor = $this->deskUser(RoleName::Doctor);
        $clinic = $this->clinic();
        CurrentClinic::select($clinic->id);
        $patient = app(PatientService::class)->create('منى', '01000000001', ContactLabel::Self, $secretary);
        $booking = app(QueueService::class)->arrive(
            app(BookingService::class)->create($patient, $clinic, today(), BookingSource::Phone, null, $secretary),
            $secretary,
        );

        Livewire::actingAs($doctor)
            ->test(DoctorScreen::class)
            ->call('toggle', $booking->id)
            ->assertSee('منى')
            ->assertDontSee('تعديل بيانات المريض');

        Livewire::actingAs($doctor)
            ->test(PatientIdentity::class, ['patientId' => $patient->id])
            ->call('edit')
            ->assertForbidden();
    }

    public function test_the_secretary_sees_arrive_no_show_and_edit_icons_on_the_queue(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic();
        CurrentClinic::select($clinic->id);
        $patient = app(PatientService::class)->create('منى', null, ContactLabel::Self, $secretary);
        app(BookingService::class)->create($patient, $clinic, today(), BookingSource::Phone, null, $secretary);

        Livewire::actingAs($secretary)
            ->test(QueuePage::class)
            ->assertSee('حضر')
            ->assertSee('لم يحضر')
            ->assertSee('تعديل');
    }

    public function test_the_doctor_does_not_see_queue_action_icons(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $doctor = $this->deskUser(RoleName::Doctor);
        $clinic = $this->clinic();
        CurrentClinic::select($clinic->id);
        $patient = app(PatientService::class)->create('منى', null, ContactLabel::Self, $secretary);
        app(BookingService::class)->create($patient, $clinic, today(), BookingSource::Phone, null, $secretary);

        Livewire::actingAs($doctor)
            ->test(QueuePage::class)
            ->assertSee('منى')
            ->assertDontSee('حضر')
            ->assertDontSee('لم يحضر')
            ->assertDontSee('تعديل');
    }

    public function test_marking_arrival_from_the_queue_shows_the_patient_on_the_doctor_screen(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $doctor = $this->deskUser(RoleName::Doctor);
        $clinic = $this->clinic();
        CurrentClinic::select($clinic->id);
        $patient = app(PatientService::class)->create('منى', null, ContactLabel::Self, $secretary);
        $booking = app(BookingService::class)->create($patient, $clinic, today(), BookingSource::Phone, null, $secretary);

        Livewire::actingAs($secretary)
            ->test(QueuePage::class)
            ->call('arrive', $booking->id)
            ->assertHasNoErrors();

        $this->assertSame(BookingStatus::Arrived, $booking->refresh()->status);

        Livewire::actingAs($doctor)
            ->test(DoctorScreen::class)
            ->assertSee('منى');
    }

    public function test_marking_no_show_from_the_queue_records_the_absence(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic();
        CurrentClinic::select($clinic->id);
        $patient = app(PatientService::class)->create('منى', null, ContactLabel::Self, $secretary);
        $booking = app(BookingService::class)->create($patient, $clinic, today(), BookingSource::Phone, null, $secretary);

        Livewire::actingAs($secretary)
            ->test(QueuePage::class)
            ->call('markNoShow', $booking->id)
            ->assertHasNoErrors();

        $this->assertSame(BookingStatus::NoShow, $booking->refresh()->status);
    }

    public function test_editing_a_queue_booking_changes_consultation_to_examination_and_saves_the_note(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic();
        CurrentClinic::select($clinic->id);
        $patient = app(PatientService::class)->create('منى', '01000000001', ContactLabel::Self, $secretary);
        $booking = app(BookingService::class)->create(
            $patient,
            $clinic,
            today(),
            BookingSource::Phone,
            null,
            $secretary,
            VisitType::Consultation,
        );

        Livewire::actingAs($secretary)
            ->test(QueuePage::class)
            ->call('edit', $booking->id)
            ->assertSee('نوع الزيارة')
            ->assertSee('إضافة كلام')
            ->assertSee('رفع الملف')
            ->set('editVisitType', VisitType::Examination->value)
            ->set('editNotes', 'تحويل لكشف')
            ->call('saveEdit')
            ->assertHasNoErrors()
            ->assertSee('تم حفظ الحجز.');

        $booking->refresh();
        $this->assertSame(VisitType::Examination, $booking->visit_type);
        $this->assertSame('تحويل لكشف', $booking->notes);
    }

    public function test_the_queue_file_stays_open_for_notes_after_arrival_without_booking_fields(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic();
        CurrentClinic::select($clinic->id);
        $patient = app(PatientService::class)->create('منى', null, ContactLabel::Self, $secretary);
        $booking = app(QueueService::class)->arrive(
            app(BookingService::class)->create($patient, $clinic, today(), BookingSource::Phone, null, $secretary),
            $secretary,
        );

        Livewire::actingAs($secretary)
            ->test(QueuePage::class)
            ->call('edit', $booking->id)
            ->assertSee('إضافة كلام')
            ->assertSee('رفع الملف')
            ->assertDontSee('حفظ التعديل')
            ->assertDontSee('نوع الزيارة');
    }

    public function test_the_daily_report_counts_completed_visits_no_shows_and_ultrasound_and_opens_the_names(): void
    {
        $admin = $this->deskUser(RoleName::Admin);
        $secretary = $this->deskUser(RoleName::Secretary);
        $doctor = $this->deskUser(RoleName::Doctor);
        $clinic = $this->clinic();
        CurrentClinic::select($clinic->id);
        $patients = app(PatientService::class);
        $bookings = app(BookingService::class);
        $queue = app(QueueService::class);
        $consultations = app(ConsultationService::class);

        $examined = $patients->create('منى كشف', '01000000011', ContactLabel::Self, $secretary);
        $examinedBooking = $queue->arrive(
            $bookings->create($examined, $clinic, today(), BookingSource::Phone, null, $secretary, VisitType::Examination),
            $secretary,
        );
        $consultations->toggleUltrasound($examinedBooking, $doctor);
        $consultations->complete($examinedBooking->refresh(), $doctor);

        $waiting = $patients->create('سارة انتظار', '01000000012', ContactLabel::Self, $secretary);
        $bookings->create($waiting, $clinic, today(), BookingSource::Phone, null, $secretary, VisitType::Consultation);

        $absent = $patients->create('يوسف غياب', '01000000013', ContactLabel::Self, $secretary);
        $bookings->markNoShow(
            $bookings->create($absent, $clinic, today(), BookingSource::Phone, null, $secretary, VisitType::FollowUp),
            $secretary,
        );

        Livewire::actingAs($admin)
            ->test(ReportsPage::class)
            ->assertSet('from', today()->toDateString())
            ->assertSet('to', today()->toDateString())
            ->assertSee('التقرير')
            ->assertSee('كشف')
            ->assertSee('سونار')
            ->assertSee('حسب المصدر')
            ->assertSee('مكالمة')
            ->assertDontSee('منى كشف')
            ->call('toggleSection', VisitType::Examination->value)
            ->assertSee('منى كشف')
            ->assertSee('01000000011')
            ->assertDontSee('سارة انتظار')
            ->call('toggleSection', VisitType::Consultation->value)
            ->assertDontSee('سارة انتظار')
            ->call('toggleSection', 'no_show')
            ->assertSee('يوسف غياب')
            ->call('toggleSection', 'ultrasound')
            ->assertSee('منى كشف');
    }

    public function test_the_doctor_marks_ultrasound_and_the_secretary_cannot(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $doctor = $this->deskUser(RoleName::Doctor);
        $clinic = $this->clinic();
        CurrentClinic::select($clinic->id);
        $patient = app(PatientService::class)->create('منى', null, ContactLabel::Self, $secretary);
        $booking = app(QueueService::class)->arrive(
            app(BookingService::class)->create($patient, $clinic, today(), BookingSource::Phone, null, $secretary),
            $secretary,
        );

        Livewire::actingAs($doctor)
            ->test(DoctorScreen::class)
            ->call('toggle', $booking->id)
            ->assertSee('عمل سونار')
            ->call('toggleUltrasound', $booking->id)
            ->assertHasNoErrors()
            ->assertSee('تم عمل سونار');

        $this->assertTrue($booking->refresh()->had_ultrasound);

        Livewire::actingAs($secretary)
            ->test(DoctorScreen::class)
            ->call('toggleUltrasound', $booking->id)
            ->assertForbidden();

        $this->assertTrue($booking->refresh()->had_ultrasound);
    }

    public function test_the_queue_and_doctor_screen_show_extra_phones_and_previous_bookings_under_the_actions(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $doctor = $this->deskUser(RoleName::Doctor);
        $clinic = $this->clinic();
        CurrentClinic::select($clinic->id);
        $patient = app(PatientService::class)->create('منى', '01000000021', ContactLabel::Self, $secretary);
        $patient->contacts()->create([
            'phone' => '01000000022',
            'label' => ContactLabel::Family,
            'is_primary' => false,
        ]);
        app(BookingService::class)->create($patient, $clinic, today()->subDay(), BookingSource::Phone, 'زيارة سابقة', $secretary);
        $booking = app(QueueService::class)->arrive(
            app(BookingService::class)->create($patient, $clinic, today(), BookingSource::Phone, null, $secretary),
            $secretary,
        );

        Livewire::actingAs($secretary)
            ->test(QueuePage::class)
            ->call('toggle', $booking->id)
            ->assertSee('01000000022')
            ->assertSee('أحد الأسرة')
            ->assertSee('الحجوزات السابقة')
            ->assertSee('زيارة سابقة');

        Livewire::actingAs($doctor)
            ->test(DoctorScreen::class)
            ->call('toggle', $booking->id)
            ->assertSee('تم الكشف')
            ->assertSee('عمل سونار')
            ->assertSee('01000000022')
            ->assertSee('الحجوزات السابقة')
            ->assertSee('زيارة سابقة');
    }

    public function test_the_doctor_cannot_open_the_reports_page(): void
    {
        $doctor = $this->deskUser(RoleName::Doctor);

        $this->actingAs($doctor)
            ->get(route('desk.reports'))
            ->assertForbidden();
    }

    public function test_tapping_the_patient_name_opens_the_row_on_desk_lists(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic();
        CurrentClinic::select($clinic->id);
        $patient = app(PatientService::class)->create('منى أحمد الطويل', '01000000001', ContactLabel::Self, $secretary);
        $booking = app(BookingService::class)->create($patient, $clinic, today(), BookingSource::Phone, null, $secretary);

        Livewire::actingAs($secretary)
            ->test(BookingsPage::class)
            ->assertSeeHtml('<span class="patient-row-name">منى أحمد الطويل</span>')
            ->assertDontSee('تعديل بيانات المريض')
            ->call('toggle', $booking->id)
            ->assertSee('تعديل بيانات المريض');

        Livewire::actingAs($secretary)
            ->test(QueuePage::class)
            ->assertSeeHtml('<span class="patient-row-name">منى أحمد الطويل</span>')
            ->assertDontSee('تعديل بيانات المريض')
            ->call('toggle', $booking->id)
            ->assertSee('تعديل بيانات المريض');

        Livewire::actingAs($secretary)
            ->test(PatientsPage::class)
            ->set('search', 'منى أحمد الطويل')
            ->assertSeeHtml('<span class="patient-row-name">منى أحمد الطويل</span>')
            ->assertDontSee('تعديل بيانات المريض')
            ->call('choose', $patient->id)
            ->assertSee('تعديل بيانات المريض');

        $doctor = $this->deskUser(RoleName::Doctor);
        $arrived = app(QueueService::class)->arrive($booking->refresh(), $secretary);

        Livewire::actingAs($doctor)
            ->test(DoctorScreen::class)
            ->assertSeeHtml('<span class="patient-row-name">منى أحمد الطويل</span>')
            ->assertDontSee('تم الكشف')
            ->call('toggle', $arrived->id)
            ->assertSee('تم الكشف');
    }

    public function test_the_opened_patient_file_shows_booking_links_for_each_visit_type(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic();
        CurrentClinic::select($clinic->id);
        $patient = app(PatientService::class)->create('منى', '01000000001', ContactLabel::Self, $secretary);

        Livewire::actingAs($secretary)
            ->test(PatientsPage::class)
            ->set('search', 'منى')
            ->call('choose', $patient->id)
            ->assertSee('كشف')
            ->assertSee('استشارة')
            ->assertSee('متابعة')
            ->assertSee('عملية')
            ->assertSeeHtml(route('desk.bookings', ['type' => VisitType::FollowUp->value, 'patient' => $patient->id]));

        $this->actingAs($secretary)
            ->get(route('desk.bookings', ['type' => VisitType::FollowUp->value, 'patient' => $patient->id]))
            ->assertOk()
            ->assertSee('حجز متابعة')
            ->assertSee('تم اختيار منى');
    }

    public function test_the_doctor_screen_shows_the_visit_type_beside_the_closed_patient_name(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $doctor = $this->deskUser(RoleName::Doctor);
        $clinic = $this->clinic();
        CurrentClinic::select($clinic->id);
        $patient = app(PatientService::class)->create('منى', null, ContactLabel::Self, $secretary);
        app(QueueService::class)->arrive(
            app(BookingService::class)->create($patient, $clinic, today(), BookingSource::Phone, null, $secretary, VisitType::Consultation),
            $secretary,
        );

        Livewire::actingAs($doctor)
            ->test(DoctorScreen::class)
            ->assertSeeHtml('<span class="patient-row-name">منى</span>')
            ->assertSeeHtml('<span class="patient-row-type">استشارة</span>')
            ->assertDontSee('تم الكشف');
    }

    public function test_a_patient_without_bookings_can_be_deleted_and_a_patient_with_a_booking_cannot(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic();
        CurrentClinic::select($clinic->id);
        $patients = app(PatientService::class);
        $duplicate = $patients->create('منى مكرر', '01000000031', ContactLabel::Self, $secretary);
        $booked = $patients->create('منى محجوز', '01000000032', ContactLabel::Self, $secretary);
        app(BookingService::class)->create($booked, $clinic, today(), BookingSource::Phone, null, $secretary);

        Livewire::actingAs($secretary)
            ->test(PatientsPage::class)
            ->set('search', 'منى مكرر')
            ->call('choose', $duplicate->id)
            ->call('deletePatient')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('patients', ['id' => $duplicate->id]);

        Livewire::actingAs($secretary)
            ->test(PatientsPage::class)
            ->set('search', 'منى محجوز')
            ->call('choose', $booked->id)
            ->call('deletePatient')
            ->assertSee('لا يمكن حذف مريض له حجوزات.');

        $this->assertDatabaseHas('patients', ['id' => $booked->id, 'name' => 'منى محجوز']);
    }

    public function test_saving_a_booking_stores_the_optional_patient_age(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic();
        CurrentClinic::select($clinic->id);

        Livewire::actingAs($secretary)
            ->test(BookingsPage::class)
            ->set('patientName', 'منى')
            ->set('age', '34')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('تم حفظ الحجز.');

        $this->assertDatabaseHas('patients', ['name' => 'منى', 'age' => 34]);
    }

    public function test_an_advertisement_booking_appears_in_the_report_source_counts(): void
    {
        $admin = $this->deskUser(RoleName::Admin);
        $secretary = $this->deskUser(RoleName::Secretary);
        $clinic = $this->clinic();
        CurrentClinic::select($clinic->id);
        $patient = app(PatientService::class)->create('منى إعلان', '01000000041', ContactLabel::Self, $secretary);

        Livewire::actingAs($secretary)
            ->test(BookingsPage::class)
            ->set('patientName', 'منى إعلان')
            ->call('choosePatient', $patient->id)
            ->set('source', BookingSource::Advertisement->value)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('bookings', [
            'patient_id' => $patient->id,
            'source' => BookingSource::Advertisement->value,
        ]);

        Livewire::actingAs($admin)
            ->test(ReportsPage::class)
            ->assertSee('إعلان')
            ->assertSeeHtml('<span>إعلان</span>');
    }

    public function test_the_report_covers_a_date_range_and_exports_the_same_period(): void
    {
        $admin = $this->deskUser(RoleName::Admin);
        $secretary = $this->deskUser(RoleName::Secretary);
        $doctor = $this->deskUser(RoleName::Doctor);
        $clinic = $this->clinic();
        CurrentClinic::select($clinic->id);
        $patients = app(PatientService::class);
        $bookings = app(BookingService::class);
        $queue = app(QueueService::class);
        $consultations = app(ConsultationService::class);

        $earlier = $patients->create('منى أمس', '01000000051', ContactLabel::Self, $secretary);
        $earlierBooking = $queue->arrive(
            $bookings->create($earlier, $clinic, today()->subDay(), BookingSource::Phone, null, $secretary, VisitType::Examination),
            $secretary,
        );
        $consultations->complete($earlierBooking->refresh(), $doctor);

        $later = $patients->create('سارة اليوم', '01000000052', ContactLabel::Self, $secretary);
        $laterBooking = $queue->arrive(
            $bookings->create($later, $clinic, today(), BookingSource::Advertisement, null, $secretary, VisitType::FollowUp),
            $secretary,
        );
        $consultations->complete($laterBooking->refresh(), $doctor);

        Livewire::actingAs($admin)
            ->test(ReportsPage::class)
            ->assertDontSee('منى أمس')
            ->set('from', today()->subDay()->toDateString())
            ->set('to', today()->toDateString())
            ->call('toggleSection', VisitType::Examination->value)
            ->assertSee('منى أمس')
            ->call('toggleSection', VisitType::FollowUp->value)
            ->assertSee('سارة اليوم')
            ->assertSeeHtml('from='.today()->subDay()->toDateString())
            ->assertSeeHtml('to='.today()->toDateString());

        $this->actingAs($admin)
            ->get(route('desk.reports.export', [
                'from' => today()->subDay()->toDateString(),
                'to' => today()->toDateString(),
            ]))
            ->assertOk();
    }
}
