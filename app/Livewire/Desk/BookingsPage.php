<?php

namespace App\Livewire\Desk;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\ContactLabel;
use App\Enums\VisitType;
use App\Models\Booking;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\PatientContact;
use App\Models\User;
use App\Services\Desk\BookingService;
use App\Services\Desk\PatientService;
use App\Support\Desk\CurrentClinic;
use App\Support\PhoneNumber;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class BookingsPage extends Component
{
    use RunsDeskRules, WithPagination;

    public function paginationView(): string
    {
        return 'livewire::bootstrap';
    }

    public string $search = '';

    public string $filterDate = '';

    public string $filterStatus = '';

    public string $filterSource = '';

    #[Locked]
    public string $visitType = '';

    public string $formVisitType = 'examination';

    public ?int $openId = null;

    public ?int $editingId = null;

    public ?int $selectedPatientId = null;

    public string $patientName = '';

    public string $phone = '';

    public string $age = '';

    public string $bookingDate = '';

    public string $source = 'phone';

    public string $notes = '';

    public string $clientToken = '';

    public ?int $queuedClinicId = null;

    public string $editDate = '';

    public string $editSource = 'phone';

    public string $editNotes = '';

    public ?string $saved = null;

    public function mount(?string $type = null): void
    {
        $this->authorize('viewAny', Booking::class);
        $visit = VisitType::tryFrom((string) $type);
        $this->visitType = $visit?->value ?? '';
        $this->formVisitType = $visit?->value ?? VisitType::Examination->value;
        $clinicDate = CurrentClinic::workingDate();
        $this->bookingDate = $clinicDate;

        $date = request()->string('date')->toString();
        $this->filterDate = $date !== '' ? $date : $clinicDate;

        $patientId = request()->integer('patient');

        if ($patientId > 0) {
            $this->choosePatient($patientId);
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilterDate(): void
    {
        if ($this->filterDate === '') {
            $this->filterDate = CurrentClinic::workingDate();
        }

        $this->resetPage();
    }

    public function updatedPatientName(): void
    {
        $this->forgetSelectionIfNameChanged();
    }

    public function choosePatient(int $patientId): void
    {
        $patient = Patient::query()->with('contacts')->findOrFail($patientId);
        $this->authorize('view', $patient);
        $this->selectedPatientId = $patient->id;
        $this->patientName = $patient->name;
        $this->phone = (string) $patient->contacts->first()?->phone;
        $this->age = $patient->age !== null ? (string) $patient->age : '';
    }

    public function toggle(int $bookingId): void
    {
        $booking = Booking::query()->findOrFail($bookingId);
        $this->authorize('view', $booking);

        if ($this->openId === $bookingId) {
            $this->openId = null;

            if ($this->editingId === $bookingId) {
                $this->resetEdit();
            }

            return;
        }

        $this->openId = $bookingId;
    }

    public function edit(int $bookingId): void
    {
        $booking = Booking::query()->with('patient.contacts')->findOrFail($bookingId);
        $this->authorize('update', $booking);
        $this->openId = $booking->id;
        $this->editingId = $booking->id;
        $this->editDate = $booking->booking_date->toDateString();
        $this->editSource = $booking->source->value;
        $this->editNotes = (string) $booking->notes;
    }

    public function save(PatientService $patients, BookingService $bookings): void
    {
        $this->saved = null;
        $token = trim($this->clientToken);

        if ($token !== '' && ! Str::isUuid($token)) {
            $this->addError('form', 'تعذر حفظ الحجز. حاول مرة أخرى.');

            return;
        }

        $this->age = trim($this->age);

        $this->validate([
            'bookingDate' => ['required', 'date'],
            'source' => ['required', Rule::enum(BookingSource::class)],
            'formVisitType' => ['required', Rule::enum(VisitType::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'patientName' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'age' => $this->age === '' ? ['nullable'] : ['integer', 'min:0', 'max:120'],
            'queuedClinicId' => ['nullable', 'integer'],
        ], [
            'bookingDate.required' => 'اختَر تاريخ الحجز.',
            'bookingDate.date' => 'تاريخ الحجز غير صحيح.',
            'patientName.required' => 'اسم المريض مطلوب.',
            'source.required' => 'اختَر مصدر الحجز.',
            'age.integer' => 'السن غير صحيح.',
            'age.min' => 'السن غير صحيح.',
            'age.max' => 'السن غير صحيح.',
        ]);

        $clinic = $this->queuedClinicId
            ? Clinic::query()->where('is_active', true)->find($this->queuedClinicId)
            : CurrentClinic::get();

        if ($clinic === null) {
            $this->addError('clinicId', 'اختَر العيادة.');

            return;
        }

        $actor = auth()->user();
        $type = $this->visitType !== ''
            ? VisitType::from($this->visitType)
            : VisitType::from($this->formVisitType);

        $saved = $this->runDesk(function () use ($patients, $bookings, $clinic, $actor, $type, $token): void {
            DB::transaction(function () use ($patients, $bookings, $clinic, $actor, $type, $token): void {
                $patient = $this->resolvePatient($patients, $actor);

                if ($this->selectedPatientId !== null && $actor->can('update', $patient)) {
                    $this->syncPatient($patient, $this->patientName, $this->phone, $this->parsedAge());
                }

                $this->authorize('create', Booking::class);
                $bookings->create(
                    $patient,
                    $clinic,
                    $this->bookingDate,
                    BookingSource::from($this->source),
                    $this->notes,
                    $actor,
                    $type,
                    $token !== '' ? $token : null,
                );
            });
        });

        if ($saved) {
            $this->resetForm();
            $this->saved = 'تم حفظ الحجز.';
            $this->dispatch('booking-saved');
        }
    }

    public function saveEdit(BookingService $bookings): void
    {
        $this->saved = null;
        $this->validate([
            'editDate' => ['required', 'date'],
            'editSource' => ['required', Rule::enum(BookingSource::class)],
            'editNotes' => ['nullable', 'string', 'max:2000'],
        ], [
            'editDate.required' => 'اختَر تاريخ الحجز.',
            'editDate.date' => 'تاريخ الحجز غير صحيح.',
            'editSource.required' => 'اختَر مصدر الحجز.',
        ]);

        $saved = $this->runDesk(function () use ($bookings): void {
            $booking = Booking::query()->with('patient.contacts')->findOrFail($this->editingId);
            $this->authorize('update', $booking);
            $bookings->update(
                $booking,
                $booking->clinic,
                $this->editDate,
                BookingSource::from($this->editSource),
                $this->editNotes,
                auth()->user(),
            );
        });

        if ($saved) {
            $this->resetEdit();
            $this->saved = 'تم حفظ الحجز.';
        }
    }

    public function cancelBooking(int $bookingId, BookingService $bookings): void
    {
        $this->changeStatus($bookingId, fn (Booking $booking, User $actor) => $bookings->cancel($booking, $actor), 'cancel');
    }

    public function markNoShow(int $bookingId, BookingService $bookings): void
    {
        $this->changeStatus($bookingId, fn (Booking $booking, User $actor) => $bookings->markNoShow($booking, $actor), 'update');
    }

    public function deleteBooking(int $bookingId, BookingService $bookings): void
    {
        $booking = Booking::query()->findOrFail($bookingId);
        $this->authorize('delete', $booking);

        if (! $this->runDesk(fn () => $bookings->delete($booking, auth()->user()))) {
            return;
        }

        if ($this->editingId === $bookingId) {
            $this->resetEdit();
        }

        if ($this->openId === $bookingId) {
            $this->openId = null;
        }

        $this->saved = 'تم حذف الحجز.';
    }

    #[On('patient-identity-saved')]
    public function refreshAfterPatientSave(): void {}

    public function render(PatientService $patients)
    {
        $clinicId = CurrentClinic::id();
        $bookings = Booking::query()
            ->with(['patient.contacts', 'clinic'])
            ->when(
                $clinicId === null,
                fn ($query) => $query->whereRaw('1 = 0'),
                fn ($query) => $query->where('clinic_id', $clinicId),
            )
            ->when($this->visitType !== '', fn ($query) => $query->where('visit_type', $this->visitType))
            ->when($this->search !== '', function ($query): void {
                $term = '%'.trim($this->search).'%';
                $query->whereHas('patient', function ($patient) use ($term): void {
                    $patient->where('name', 'like', $term)
                        ->orWhereHas('contacts', fn ($contacts) => $contacts->where('phone', 'like', $term));
                });
            })
            ->whereDate('booking_date', $this->filterDate !== '' ? $this->filterDate : CurrentClinic::workingDate())
            ->when($this->filterStatus !== '', fn ($query) => $query->where('status', $this->filterStatus))
            ->when($this->filterSource !== '', fn ($query) => $query->where('source', $this->filterSource))
            ->orderBy('id')
            ->paginate(12);

        $phones = $bookings->getCollection()
            ->flatMap(fn (Booking $booking) => $booking->patient->contacts->pluck('phone'))
            ->filter()
            ->unique()
            ->values();

        $shared = $phones->isEmpty()
            ? collect()
            : PatientContact::query()->whereIn('phone', $phones)->with('patient')->get()->groupBy('phone');

        $visit = VisitType::tryFrom($this->visitType);

        return view('livewire.desk.bookings-page', [
            'bookings' => $bookings,
            'candidates' => $this->candidates($patients),
            'sharedContacts' => $shared,
            'statuses' => BookingStatus::cases(),
            'sources' => BookingSource::cases(),
            'visitTypes' => VisitType::cases(),
            'formTitle' => $visit?->heading() ?? 'حجز جديد',
            'lockedType' => $visit !== null,
        ]);
    }

    /**
     * @return Collection<int, Patient>
     */
    private function candidates(PatientService $patients): Collection
    {
        $found = collect();

        if (trim($this->patientName) !== '') {
            $found = $found->merge($patients->search($this->patientName));
        }

        if (trim($this->phone) !== '') {
            $found = $found->merge($patients->search($this->phone));
        }

        return $found->unique('id')->values();
    }

    private function resolvePatient(PatientService $patients, User $actor): Patient
    {
        if ($this->selectedPatientId) {
            return Patient::query()->findOrFail($this->selectedPatientId);
        }

        $this->authorize('create', Patient::class);

        return $patients->create(
            $this->patientName,
            $this->phone !== '' ? $this->phone : null,
            ContactLabel::Self,
            $actor,
            $this->parsedAge(),
        );
    }

    private function syncPatient(Patient $patient, string $name, string $phone, ?int $age): void
    {
        $this->authorize('update', $patient);
        $patient->name = trim($name);

        if ($age !== null) {
            $patient->age = $age;
        }

        $patient->save();

        $normalized = PhoneNumber::normalize($phone);

        if ($normalized === null || $patient->contacts()->where('phone', $normalized)->exists()) {
            return;
        }

        $patient->contacts()->create([
            'phone' => $normalized,
            'label' => ContactLabel::Self,
            'is_primary' => $patient->contacts()->doesntExist(),
        ]);
    }

    private function forgetSelectionIfNameChanged(): void
    {
        if ($this->selectedPatientId === null) {
            return;
        }

        $patient = Patient::query()->find($this->selectedPatientId);

        if ($patient === null || $patient->name !== trim($this->patientName)) {
            $this->selectedPatientId = null;
        }
    }

    private function changeStatus(int $bookingId, callable $action, string $ability): void
    {
        $booking = Booking::query()->findOrFail($bookingId);
        $this->authorize($ability, $booking);
        $this->runDesk(fn () => $action($booking, auth()->user()));
    }

    private function resetForm(): void
    {
        $this->reset('selectedPatientId', 'patientName', 'phone', 'age', 'notes', 'clientToken', 'queuedClinicId');
        $this->source = 'phone';
        $this->bookingDate = CurrentClinic::workingDate();
        $this->formVisitType = $this->visitType !== '' ? $this->visitType : VisitType::Examination->value;
    }

    private function resetEdit(): void
    {
        $this->reset('editingId', 'editNotes');
        $this->editSource = 'phone';
        $this->editDate = '';
    }

    private function parsedAge(): ?int
    {
        $age = trim($this->age);

        return $age === '' ? null : (int) $age;
    }
}
