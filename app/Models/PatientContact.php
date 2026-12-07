<?php

namespace App\Models;

use App\Enums\ContactLabel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['patient_id', 'phone', 'label', 'is_primary'])]
class PatientContact extends Model
{
    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'label' => ContactLabel::class,
            'is_primary' => 'boolean',
        ];
    }
}
