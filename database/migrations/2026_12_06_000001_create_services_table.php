<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table 2: services
 * The clinic's services and their current prices (in LYD).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();      // e.g. "Filling"
            $table->decimal('price', 10, 2);            // current price
            $table->boolean('is_active')->default(true); // hidden from new bookings when false
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
