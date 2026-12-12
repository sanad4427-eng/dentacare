<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One entry on the dental chart.
 * "price" is copied from the service when the treatment is done,
 * so later price changes do not change old records.
 */
class ToothRecord extends Model
{
    protected $fillable = [
        'patient_id', 'dentist_id', 'service_id', 'appointment_id', 'invoice_id',
        'tooth_number', 'diagnosis', 'notes', 'price', 'treated_at',
    ];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'treated_at' => 'date'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function dentist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dentist_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
