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

    public function create(string $name, ?string $phone, ContactLabel $label, ?User $actor): Patient
    {
        if ($actor !== null && ! $actor->can(Permissions::PatientsCreate)) {
            throw new AuthorizationException;
        }

        $name = trim($name);

        if ($name === '') {
            throw new DeskRuleException('name', 'اسم المريض مطلوب.');
        }

        return DB::transaction(function () use ($name, $phone, $label, $actor): Patient {
            $patient = Patient::query()->create([
                'name' => $name,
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
                'after' => ['name' => $name, 'phone' => $normalized],
            ]);

            return $patient->load('contacts');
        });
    }

    public function update(Patient $patient, string $name, ?string $phone, User $actor): Patient
    {
        if (! $actor->can(Permissions::PatientsUpdate)) {
            throw new AuthorizationException;
        }

        $name = trim($name);

        if ($name === '') {
            throw new DeskRuleException('name', 'اسم المريض مطلوب.');
        }

        return DB::transaction(function () use ($patient, $name, $phone, $actor): Patient {
            $patient->load('contacts');
            $primary = $patient->contacts->firstWhere('is_primary', true) ?? $patient->contacts->first();
            $before = [
                'name' => $patient->name,
                'phone' => $primary?->phone,
            ];

            $patient->name = $name;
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
                    'phone' => $updatedPrimary?->phone,
                ],
            ]);

            return $patient;
        });
    }
}
