<?php

namespace Database\Factories;

use App\Models\Mountain;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mountain>
 */
class MountainFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Mount '.fake()->unique()->lastName(),
            'summary' => fake()->sentence(),
            'elevation_m' => fake()->numberBetween(2000, 5895),
            'latitude' => -3.0764,
            'longitude' => 37.354,
            'is_published' => true,
        ];
    }
}
