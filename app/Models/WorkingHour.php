<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The working hours of one dentist on one day of the week. */
class WorkingHour extends Model
{
    protected $fillable = ['dentist_id', 'day_of_week', 'start_time', 'end_time'];

    // 0 = Sunday ... 6 = Saturday (same as the database design)
    public const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    public function dentist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dentist_id');
    }

    public function getDayNameAttribute(): string
    {
        return self::DAYS[$this->day_of_week] ?? '';
    }
}
