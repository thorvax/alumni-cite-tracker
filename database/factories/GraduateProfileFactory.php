<?php

namespace Database\Factories;

use App\Models\GraduateProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Personal and contact details. Use GraduateFactory::withProfile() to make a
 * graduate with one.
 *
 * @extends Factory<GraduateProfile>
 */
class GraduateProfileFactory extends Factory
{
    protected $model = GraduateProfile::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'birth_date' => fake()->dateTimeBetween('-30 years', '-21 years')->format('Y-m-d'),
            'gender' => fake()->randomElement(['Male', 'Female']),
            'civil_status' => fake()->randomElement(['Single', 'Single', 'Married']),
            'contact_number' => '09'.fake()->numerify('#########'),
            'current_address' => 'Urdaneta City, Pangasinan',
            'region' => 'Region I (Ilocos Region)',
            'province' => 'Pangasinan',
            'city' => 'City of Urdaneta',
            'barangay' => fake()->randomElement(['Anonas', 'Nancamaliran East', 'San Vicente', 'Poblacion']),
        ];
    }
}
