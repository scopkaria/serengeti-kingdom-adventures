<?php

namespace Database\Factories;

use App\Models\Traveller;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Traveller>
 */
class TravellerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'locale' => 'en',
            'email_verified_at' => now(),
            'last_login_at' => now(),
        ];
    }

    public function wantsUpdates(): static
    {
        return $this->state(fn () => ['wants_updates' => true, 'wants_updates_at' => now()]);
    }
}
