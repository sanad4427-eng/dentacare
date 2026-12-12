<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * An appointment between a patient and a dentist.
 * The database itself refuses double booking (see the migration).
 */
class Appointment extends Model
{
    use HasFactory;

    public const STATUS_BOOKED = 'booked';
    public const STATUS_DONE = 'done';
    public const STATUS_CANCELLED = 'cancelled';

    // active_slot is calculated by the database, so it is NOT fillable.
    protected $fillable = [
        'patient_id', 'dentist_id', 'receptionist_id', 'service_id',
        'appointment_date', 'start_time', 'end_time', 'status',
    ];

    /*
     * Always save the date as "2026-12-13" and the times as "10:00:00".
     * The double-booking rule compares these values exactly, so
     * "10:00" and "10:00:00" must never be saved as two different values.
     */
    protected function appointmentDate(): Attribute
    {
        return Attribute::make(set: fn ($value) => Carbon::parse($value)->toDateString());
    }

    protected function startTime(): Attribute
    {
        return Attribute::make(set: fn ($value) => Carbon::parse($value)->format('H:i:s'));
    }

    protected function endTime(): Attribute
    {
        return Attribute::make(set: fn ($value) => Carbon::parse($value)->format('H:i:s'));
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function dentist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dentist_id');
    }

    public function receptionist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receptionist_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function reminder(): HasOne
    {
        return $this->hasOne(Reminder::class);
    }

    public function toothRecords(): HasMany
    {
        return $this->hasMany(ToothRecord::class);
    }
}
