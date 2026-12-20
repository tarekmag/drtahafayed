<?php

namespace Database\Factories;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\VisitType;
use App\Models\Booking;
use App\Models\Clinic;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'clinic_id' => fn (): int => Clinic::query()->create([
                'slug' => 'clinic-'.Str::lower(Str::random(8)),
                'name' => ['ar' => 'عيادة', 'en' => 'Clinic'],
                'address' => ['ar' => 'عنوان', 'en' => 'Address'],
                'days' => [0, 1, 2, 3, 4, 5, 6],
                'opens' => '10:00',
                'closes' => '22:00',
                'photos' => [],
                'is_active' => true,
            ])->id,
            'booking_date' => today()->toDateString(),
            'source' => BookingSource::Phone,
            'visit_type' => VisitType::Examination,
            'status' => BookingStatus::New,
            'had_ultrasound' => false,
        ];
    }
}
