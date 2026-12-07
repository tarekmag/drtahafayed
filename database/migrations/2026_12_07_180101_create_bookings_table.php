<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('clinic_id')->constrained()->restrictOnDelete();
            $table->date('booking_date');
            $table->string('source');
            $table->string('status');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('arrived_at')->nullable();
            $table->unsignedInteger('queue_number')->nullable();
            $table->unsignedInteger('sort_order')->nullable();
            $table->string('priority_reason')->nullable();
            $table->text('priority_note')->nullable();
            $table->unsignedTinyInteger('active_slot')->nullable();
            $table->timestamps();

            $table->unique(['clinic_id', 'booking_date', 'queue_number'], 'bookings_clinic_date_queue_unique');
            $table->unique(['clinic_id', 'booking_date', 'sort_order'], 'bookings_clinic_date_sort_unique');
            $table->unique(['patient_id', 'clinic_id', 'booking_date', 'active_slot'], 'bookings_active_slot_unique');
            $table->index('booking_date');
            $table->index('status');
            $table->index('source');
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE bookings ADD CONSTRAINT bookings_active_slot_check CHECK (active_slot IS NULL OR active_slot = 1)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
