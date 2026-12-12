<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Makes fake users for tests and seeders.
 * Example: User::factory()->dentist()->create();
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'password' => static::$password ??= Hash::make('password'),
            'phone' => '09'.fake()->numerify('########'),
            'role' => User::ROLE_RECEPTIONIST,
            'specialty' => null,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => User::ROLE_ADMIN]);
    }

    public function dentist(): static
    {
        return $this->state(fn () => ['role' => User::ROLE_DENTIST, 'specialty' => 'General Dentistry']);
    }

    public function receptionist(): static
    {
        return $this->state(fn () => ['role' => User::ROLE_RECEPTIONIST]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
