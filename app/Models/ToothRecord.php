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

    /**
     * Tooth numbers in the FDI system used by dentists:
     * first digit = quarter of the mouth (1–4), second digit = tooth (1–8).
     * Upper right 18…11, upper left 21…28, lower left 31…38, lower right 48…41.
     */
    public static function validToothNumbers(): array
    {
        $numbers = [];
        foreach ([1, 2, 3, 4] as $quarter) {
            foreach (range(1, 8) as $tooth) {
                $numbers[] = $quarter * 10 + $tooth;
            }
        }

        return $numbers;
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
