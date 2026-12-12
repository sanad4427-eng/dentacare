<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A patient's bill.
 * Paid and remaining amounts are NOT columns: they are calculated
 * from the payments, so they are always correct.
 */
class Invoice extends Model
{
    use HasFactory;

    protected $fillable = ['patient_id', 'total_amount', 'status'];

    protected function casts(): array
    {
        return ['total_amount' => 'decimal:2'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function toothRecords(): HasMany
    {
        return $this->hasMany(ToothRecord::class);
    }

    /** $invoice->paid_amount = sum of all payments */
    public function getPaidAmountAttribute(): float
    {
        return (float) $this->payments()->sum('amount');
    }

    /** $invoice->remaining_amount = total - paid */
    public function getRemainingAmountAttribute(): float
    {
        return round((float) $this->total_amount - $this->paid_amount, 2);
    }

    /** Recalculate the status (unpaid / partial / paid) from the payments. */
    public function refreshStatus(): void
    {
        $paid = $this->paid_amount;

        $this->status = match (true) {
            $paid <= 0 => 'unpaid',
            $paid < (float) $this->total_amount => 'partial',
            default => 'paid',
        };

        $this->save();
    }
}
