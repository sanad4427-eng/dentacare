<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table 6: reminders
 * One reminder for each appointment, shown INSIDE the system to the
 * receptionist (no SMS). The receptionist calls the patient, then marks it done.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->unique()->constrained('appointments')->cascadeOnDelete();
            $table->date('remind_date');                // one day before the appointment
            $table->enum('status', ['pending', 'done'])->default('pending');
            $table->foreignId('done_by')->nullable()->constrained('users'); // receptionist who called
            $table->dateTime('done_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminders');
    }
};
