<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** In-system reminder for the receptionist (no SMS is sent to the patient). */
class Reminder extends Model
{
    protected $fillable = ['appointment_id', 'remind_date', 'status', 'done_by', 'done_at'];

    protected function casts(): array
    {
        return ['remind_date' => 'date', 'done_at' => 'datetime'];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /** The receptionist who called the patient. */
    public function doneBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'done_by');
    }
}
