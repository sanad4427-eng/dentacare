<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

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

    /**
     * Is the time from $start to $end on $date inside this dentist's working hours?
     * Carbon's dayOfWeek is 0 = Sunday ... 6 = Saturday, the same as our column.
     */
    public static function covers(int $dentistId, string $date, string $start, string $end): bool
    {
        $hours = static::where('dentist_id', $dentistId)
            ->where('day_of_week', Carbon::parse($date)->dayOfWeek)
            ->first();

        if (! $hours) {
            return false; // the dentist does not work on that day
        }

        $toSeconds = fn ($time) => Carbon::parse($time)->secondsSinceMidnight();

        return $toSeconds($start) >= $toSeconds($hours->start_time)
            && $toSeconds($end) <= $toSeconds($hours->end_time);
    }

    public function getDayNameAttribute(): string
    {
        return self::DAYS[$this->day_of_week] ?? '';
    }
}
