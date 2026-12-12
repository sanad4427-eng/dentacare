<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table 5: appointments
 * Every appointment between a patient and a dentist.
 *
 * NO DOUBLE BOOKING (NFR-10):
 *   "active_slot" is a generated column: it is 1 when the appointment is
 *   not cancelled, and NULL when it is cancelled.
 *   The UNIQUE index (dentist_id, appointment_date, start_time, active_slot)
 *   makes the DATABASE refuse two active appointments for the same dentist
 *   at the same time. Because NULL values never clash in a unique index,
 *   a cancelled appointment frees its time so it can be booked again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('dentist_id')->constrained('users');
            $table->foreignId('receptionist_id')->constrained('users'); // who booked it
            $table->foreignId('service_id')->constrained('services');
            $table->date('appointment_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->enum('status', ['booked', 'done', 'cancelled'])->default('booked');
            $table->tinyInteger('active_slot')
                ->nullable()
                ->storedAs("CASE WHEN status = 'cancelled' THEN NULL ELSE 1 END");
            $table->timestamps();

            $table->unique(
                ['dentist_id', 'appointment_date', 'start_time', 'active_slot'],
                'appointments_no_double_booking'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
