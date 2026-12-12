<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table 1: users
 * All staff accounts live in ONE table. The "role" column decides
 * what each person can see: admin, dentist or receptionist.
 * Patients are NOT users (they never log in).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);                 // full name
            $table->string('username', 50)->unique();    // used to log in
            $table->string('password');                  // stored hashed, never plain text
            $table->string('phone', 20)->nullable();
            $table->enum('role', ['admin', 'dentist', 'receptionist']);
            $table->string('specialty', 100)->nullable(); // dentists only
            $table->boolean('is_active')->default(true);  // false = account disabled, cannot log in
            $table->rememberToken();
            $table->timestamps();
        });

        // Laravel keeps login sessions in this table (SESSION_DRIVER=database).
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
