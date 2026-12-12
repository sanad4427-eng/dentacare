<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table 11: treatment_sessions
 * The sessions of each treatment plan.
 * Deleting a plan deletes all its sessions (cascade).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('treatment_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('treatment_plan_id')->constrained('treatment_plans')->cascadeOnDelete();
            $table->tinyInteger('session_number');   // 1, 2, 3 ...
            $table->string('procedure', 150);
            $table->tinyInteger('tooth_number')->nullable();
            $table->date('expected_date');
            $table->enum('status', ['planned', 'done'])->default('planned');
            $table->date('done_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treatment_sessions');
    }
};
