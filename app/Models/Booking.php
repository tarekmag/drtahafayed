<?php

namespace App\Models;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\QueuePriorityReason;
use App\Enums\VisitType;
use App\Support\ArabicDuration;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'patient_id',
    'clinic_id',
    'booking_date',
    'source',
    'visit_type',
    'status',
    'notes',
    'had_ultrasound',
    'created_by',
    'client_token',
    'arrived_at',
    'queue_number',
    'sort_order',
    'priority_reason',
    'priority_note',
    'active_slot',
])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Booking $booking): void {
            $status = $booking->status instanceof BookingStatus
                ? $booking->status
                : BookingStatus::from((string) $booking->status);

            if ($status === BookingStatus::Cancelled) {
                $booking->active_slot = null;
                $booking->sort_order = null;
            } else {
                $booking->active_slot = 1;
            }
        });
    }

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * @return BelongsTo<Clinic, $this>
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<PatientNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(PatientNote::class);
    }

    public function waitedFor(): ?string
    {
        return ArabicDuration::waitedSince($this->arrived_at);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'source' => BookingSource::class,
            'visit_type' => VisitType::class,
            'status' => BookingStatus::class,
            'had_ultrasound' => 'boolean',
            'arrived_at' => 'datetime',
            'queue_number' => 'integer',
            'sort_order' => 'integer',
            'priority_reason' => QueuePriorityReason::class,
            'active_slot' => 'integer',
        ];
    }
}
