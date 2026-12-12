<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A staff member: admin, dentist or receptionist.
 * The "role" column decides which pages the user can open
 * (see app/Http/Middleware/EnsureUserHasRole.php).
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    // The three roles of the system. Using constants avoids typing mistakes.
    public const ROLE_ADMIN = 'admin';
    public const ROLE_DENTIST = 'dentist';
    public const ROLE_RECEPTIONIST = 'receptionist';

    public const ROLES = [self::ROLE_ADMIN, self::ROLE_DENTIST, self::ROLE_RECEPTIONIST];

    // Columns that may be filled from a form.
    protected $fillable = ['name', 'username', 'password', 'phone', 'role', 'specialty', 'is_active'];

    // Never send these to the browser.
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',   // Laravel hashes the password automatically
            'is_active' => 'boolean',
        ];
    }

    /** Is this user one of the given roles? e.g. $user->hasRole('admin') */
    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isDentist(): bool
    {
        return $this->role === self::ROLE_DENTIST;
    }

    public function isReceptionist(): bool
    {
        return $this->role === self::ROLE_RECEPTIONIST;
    }

    // ----- Relationships -----

    /** A dentist has working hours (one row per day). */
    public function workingHours(): HasMany
    {
        return $this->hasMany(WorkingHour::class, 'dentist_id');
    }

    /** Appointments where this user is the dentist. */
    public function dentistAppointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'dentist_id');
    }

    /** Appointments this receptionist booked. */
    public function bookedAppointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'receptionist_id');
    }
}
