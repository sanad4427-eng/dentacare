<?php

namespace Database\Factories;

use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Patient> */
class PatientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'phone' => '09'.fake()->unique()->numerify('########'),
            'date_of_birth' => fake()->dateTimeBetween('-70 years', '-5 years')->format('Y-m-d'),
            'gender' => fake()->randomElement(['male', 'female']),
            'address' => 'Benghazi',
            'chronic_diseases' => null,
            'allergies' => null,
            'notes' => null,
        ];
    }
}
