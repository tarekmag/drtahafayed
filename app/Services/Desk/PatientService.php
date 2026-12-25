<?php

namespace App\Services\Desk;

use App\Enums\ContactLabel;
use App\Models\Patient;
use App\Models\User;
use App\Support\Authorization\Permissions;
use App\Support\PhoneNumber;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PatientService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @return Collection<int, Patient>
     */
    public function search(string $term): Collection
    {
        $term = trim($term);

        if ($term === '') {
            return collect();
        }

        $phone = PhoneNumber::normalize($term);

        return Patient::query()
            ->with(['contacts', 'bookings.clinic'])
            ->where(function ($query) use ($term, $phone): void {
                $query->where('name', 'like', '%'.$term.'%');

                if ($phone !== null) {
                    $query->orWhereHas('contacts', function ($contacts) use ($phone): void {
                        $contacts->where('phone', 'like', '%'.$phone.'%');
                    });
                }
            })
            ->orderBy('name')
            ->limit(20)
            ->get();
    }

    /**
     * @return Collection<int, Patient>
     */
    public function othersSharingPhone(Patient $patient): Collection
    {
        $phones = $patient->contacts->pluck('phone')->filter()->values();

        if ($phones->isEmpty()) {
            return collect();
        }

        return Patient::query()
            ->whereKeyNot($patient->id)
            ->whereHas('contacts', function ($contacts) use ($phones): void {
                $contacts->whereIn('phone', $phones->all());
            })
            ->with(['contacts', 'bookings.clinic'])
            ->orderBy('name')
            ->get();
    }

    public function create(string $name, ?string $phone, ContactLabel $label, ?User $actor, ?int $age = null): Patient
    {
        if ($actor !== null && ! $actor->can(Permissions::PatientsCreate)) {
            throw new AuthorizationException;
        }

        $name = trim($name);

        if ($name === '') {
            throw new DeskRuleException('name', 'اسم المريض مطلوب.');
        }

        $age = $this->normalizedAge($age);

        return DB::transaction(function () use ($name, $phone, $label, $actor, $age): Patient {
            $patient = Patient::query()->create([
                'name' => $name,
                'age' => $age,
                'created_by' => $actor?->id,
            ]);

            $normalized = PhoneNumber::normalize($phone);

            if ($normalized !== null) {
                $patient->contacts()->create([
                    'phone' => $normalized,
                    'label' => $label,
                    'is_primary' => true,
                ]);
            }

            $this->audit->record($actor, 'patient.created', $patient, [
                'after' => ['name' => $name, 'age' => $age, 'phone' => $normalized],
            ]);

            return $patient->load('contacts');
        });
    }

    public function update(Patient $patient, string $name, ?string $phone, User $actor, ?int $age = null): Patient
    {
        if (! $actor->can(Permissions::PatientsUpdate)) {
            throw new AuthorizationException;
        }

        $name = trim($name);

        if ($name === '') {
            throw new DeskRuleException('name', 'اسم المريض مطلوب.');
        }

        $age = $this->normalizedAge($age);

        return DB::transaction(function () use ($patient, $name, $phone, $actor, $age): Patient {
            $patient->load('contacts');
            $primary = $patient->contacts->firstWhere('is_primary', true) ?? $patient->contacts->first();
            $before = [
                'name' => $patient->name,
                'age' => $patient->age,
                'phone' => $primary?->phone,
            ];

            $patient->name = $name;
            $patient->age = $age;
            $patient->save();

            $normalized = PhoneNumber::normalize($phone);

            if ($normalized !== null) {
                $existing = $patient->contacts->firstWhere('phone', $normalized);

                if ($existing !== null) {
                    if (! $existing->is_primary) {
                        $patient->contacts()->update(['is_primary' => false]);
                        $existing->is_primary = true;
                        $existing->save();
                    }
                } elseif ($primary !== null) {
                    $primary->phone = $normalized;
                    $primary->save();
                } else {
                    $patient->contacts()->create([
                        'phone' => $normalized,
                        'label' => ContactLabel::Self,
                        'is_primary' => true,
                    ]);
                }
            }

            $patient->load('contacts');
            $updatedPrimary = $patient->contacts->firstWhere('is_primary', true) ?? $patient->contacts->first();

            $this->audit->record($actor, 'patient.updated', $patient, [
                'before' => $before,
                'after' => [
                    'name' => $patient->name,
                    'age' => $patient->age,
                    'phone' => $updatedPrimary?->phone,
                ],
            ]);

            return $patient;
        });
    }

    public function delete(Patient $patient, User $actor): void
    {
        if (! $actor->can(Permissions::PatientsDelete)) {
            throw new AuthorizationException;
        }

        if ($patient->bookings()->exists()) {
            throw new DeskRuleException('patient', 'لا يمكن حذف مريض له حجوزات.');
        }

        DB::transaction(function () use ($patient, $actor): void {
            $patient->load('files');

            $this->audit->record($actor, 'patient.deleted', $patient, [
                'before' => [
                    'name' => $patient->name,
                    'age' => $patient->age,
                ],
            ]);

            foreach ($patient->files as $file) {
                Storage::disk('local')->delete($file->path);
            }

            $patient->delete();
        });
    }

    private function normalizedAge(?int $age): ?int
    {
        if ($age === null) {
            return null;
        }

        if ($age < 0 || $age > 120) {
            throw new DeskRuleException('age', 'السن غير صحيح.');
        }

        return $age;
    }
}
