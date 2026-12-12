<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A treatment that needs many sessions, e.g. "Root canal – tooth 36". */
class TreatmentPlan extends Model
{
    protected $fillable = ['patient_id', 'dentist_id', 'title', 'start_date', 'status'];

    protected function casts(): array
    {
        return ['start_date' => 'date'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function dentist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dentist_id');
    }

    /** Deleting a plan deletes its sessions (cascade in the database). */
    public function sessions(): HasMany
    {
        return $this->hasMany(TreatmentSession::class)->orderBy('session_number');
    }
}
