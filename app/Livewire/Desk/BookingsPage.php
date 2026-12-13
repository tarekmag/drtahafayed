<?php

namespace App\Livewire\Desk;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\ContactLabel;
use App\Models\Booking;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\PatientContact;
use App\Models\User;
use App\Services\Desk\BookingService;
use App\Services\Desk\DeskRuleException;
use App\Services\Desk\PatientService;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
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

    public string $filterClinic = '';

    public string $filterDate = '';

    public string $filterStatus = '';

    public string $filterSource = '';

    public ?int $editingId = null;

    public ?int $selectedPatientId = null;

    public bool $confirmNewPatient = false;

    public string $patientName = '';

    public string $phone = '';

    public string $contactLabel = 'self';

    public string $clinicId = '';

    public string $bookingDate = '';

    public string $source = 'phone';

    public string $notes = '';

    public ?string $saved = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Booking::class);
        $this->bookingDate = today()->toDateString();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function choosePatient(int $patientId): void
    {
        $patient = Patient::query()->findOrFail($patientId);
        $this->authorize('view', $patient);
        $this->selectedPatientId = $patient->id;
        $this->patientName = $patient->name;
        $this->phone = (string) $patient->contacts->first()?->phone;
        $this->confirmNewPatient = false;
    }

    public function edit(int $bookingId): void
    {
        $booking = Booking::query()->with('patient.contacts')->findOrFail($bookingId);
        $this->authorize('update', $booking);
        $this->editingId = $booking->id;
        $this->selectedPatientId = $booking->patient_id;
        $this->patientName = $booking->patient->name;
        $this->phone = (string) $booking->patient->contacts->first()?->phone;
        $this->clinicId = (string) $booking->clinic_id;
        $this->bookingDate = $booking->booking_date->toDateString();
        $this->source = $booking->source->value;
        $this->notes = (string) $booking->notes;
        $this->confirmNewPatient = false;
    }

    public function save(PatientService $patients, BookingService $bookings): void
    {
        $this->saved = null;
        $this->validate([
            'clinicId' => ['required', 'exists:clinics,id'],
            'bookingDate' => ['required', 'date'],
            'source' => ['required', Rule::enum(BookingSource::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'patientName' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'contactLabel' => ['required', Rule::enum(ContactLabel::class)],
        ], [
            'clinicId.required' => 'اختَر العيادة.',
            'clinicId.exists' => 'العيادة المختارة غير موجودة.',
            'bookingDate.required' => 'اختَر تاريخ الحجز.',
            'bookingDate.date' => 'تاريخ الحجز غير صحيح.',
            'patientName.required' => 'اسم المريض مطلوب.',
            'source.required' => 'اختَر مصدر الحجز.',
        ]);

        $clinic = Clinic::query()->findOrFail($this->clinicId);
        $actor = auth()->user();

        $saved = $this->runDesk(function () use ($patients, $bookings, $clinic, $actor): void {
            if ($this->editingId) {
                $booking = Booking::query()->findOrFail($this->editingId);
                $this->authorize('update', $booking);
                $bookings->update(
                    $booking,
                    $clinic,
                    $this->bookingDate,
                    BookingSource::from($this->source),
                    $this->notes,
                    $actor,
                );

                return;
            }

            $patient = $this->resolvePatient($patients, $actor);
            $this->authorize('create', Booking::class);
            $bookings->create(
                $patient,
                $clinic,
                $this->bookingDate,
                BookingSource::from($this->source),
                $this->notes,
                $actor,
            );
        });

        if ($saved) {
            $this->resetForm();
            $this->saved = 'تم حفظ الحجز.';
        }
    }

    public function confirmBooking(int $bookingId, BookingService $bookings): void
    {
        $this->changeStatus($bookingId, fn (Booking $booking, User $actor) => $bookings->confirm($booking, $actor), 'update');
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
            $this->resetForm();
        }

        $this->saved = 'تم حذف الحجز.';
    }

    public function render(PatientService $patients)
    {
        $bookings = Booking::query()
            ->with(['patient.contacts', 'clinic'])
            ->when($this->search !== '', function ($query): void {
                $term = '%'.trim($this->search).'%';
                $query->whereHas('patient', function ($patient) use ($term): void {
                    $patient->where('name', 'like', $term)
                        ->orWhereHas('contacts', fn ($contacts) => $contacts->where('phone', 'like', $term));
                });
            })
            ->when($this->filterClinic !== '', fn ($query) => $query->where('clinic_id', $this->filterClinic))
            ->when($this->filterDate !== '', fn ($query) => $query->whereDate('booking_date', $this->filterDate))
            ->when($this->filterStatus !== '', fn ($query) => $query->where('status', $this->filterStatus))
            ->when($this->filterSource !== '', fn ($query) => $query->where('source', $this->filterSource))
            ->orderByDesc('booking_date')
            ->orderByDesc('id')
            ->paginate(12);

        $phones = $bookings->getCollection()
            ->flatMap(fn (Booking $booking) => $booking->patient->contacts->pluck('phone'))
            ->filter()
            ->unique()
            ->values();

        $shared = $phones->isEmpty()
            ? collect()
            : PatientContact::query()->whereIn('phone', $phones)->with('patient')->get()->groupBy('phone');

        return view('livewire.desk.bookings-page', [
            'bookings' => $bookings,
            'clinics' => $this->clinics(),
            'candidates' => $this->candidates($patients),
            'sharedContacts' => $shared,
            'statuses' => BookingStatus::cases(),
            'sources' => BookingSource::cases(),
            'labels' => ContactLabel::cases(),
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

        if (! $this->confirmNewPatient) {
            throw new DeskRuleException('patient', 'راجع النتائج أولاً، ثم اختر المريض أو أكّد إنشاء مريض جديد.');
        }

        $this->authorize('create', Patient::class);

        return $patients->create(
            $this->patientName,
            $this->phone !== '' ? $this->phone : null,
            ContactLabel::from($this->contactLabel),
            $actor,
        );
    }

    private function changeStatus(int $bookingId, callable $action, string $ability): void
    {
        $booking = Booking::query()->findOrFail($bookingId);
        $this->authorize($ability, $booking);
        $this->runDesk(fn () => $action($booking, auth()->user()));
    }

    private function resetForm(): void
    {
        $this->reset('editingId', 'selectedPatientId', 'confirmNewPatient', 'patientName', 'phone', 'notes');
        $this->contactLabel = 'self';
        $this->source = 'phone';
        $this->bookingDate = today()->toDateString();
    }

    /**
     * @return Collection<int, Clinic>
     */
    private function clinics(): Collection
    {
        return Clinic::query()->where('is_active', true)->orderBy('sort')->get();
    }
}
