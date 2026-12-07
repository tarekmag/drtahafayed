<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queue_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->date('queue_date');
            $table->unsignedInteger('last_queue_number')->default(0);
            $table->unsignedInteger('last_sort_order')->default(0);
            $table->timestamps();

            $table->unique(['clinic_id', 'queue_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queue_days');
    }
};
