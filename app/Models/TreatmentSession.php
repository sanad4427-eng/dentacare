<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One session of a treatment plan. */
class TreatmentSession extends Model
{
    protected $fillable = [
        'treatment_plan_id', 'session_number', 'procedure',
        'tooth_number', 'expected_date', 'status', 'done_at',
    ];

    protected function casts(): array
    {
        return ['expected_date' => 'date', 'done_at' => 'date'];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(TreatmentPlan::class, 'treatment_plan_id');
    }
}
