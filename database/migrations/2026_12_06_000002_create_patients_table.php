<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table 3: patients
 * Personal information and health history of each patient.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 50);
            $table->string('last_name', 50);
            $table->string('phone', 20)->unique();   // unique: used to search for the patient
            $table->date('date_of_birth');
            $table->enum('gender', ['male', 'female']);
            $table->string('address')->nullable();
            $table->string('chronic_diseases')->nullable();
            $table->string('allergies')->nullable();
            $table->text('notes')->nullable();       // health history notes
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
