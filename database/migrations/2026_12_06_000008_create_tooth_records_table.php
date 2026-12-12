<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table 9: tooth_records
 * Each row is one entry on the dental chart: one treatment for one patient.
 * "price" is COPIED from the service at treatment time, so changing a
 * service price later does not change old records or invoices.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tooth_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('dentist_id')->constrained('users');      // who did the treatment
            $table->foreignId('service_id')->constrained('services');   // the procedure
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete(); // the visit
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();         // billed in
            $table->tinyInteger('tooth_number')->nullable(); // 11–48 (FDI); empty for e.g. a check-up
            $table->string('diagnosis');
            $table->text('notes')->nullable();
            $table->decimal('price', 10, 2);                 // price at the time of treatment
            $table->date('treated_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tooth_records');
    }
};
