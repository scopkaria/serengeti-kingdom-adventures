<?php

namespace Database\Factories;

use App\Models\Mountain;
use App\Models\MountainRoute;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MountainRoute>
 */
class MountainRouteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->lastName().' Route';

        return [
            'mountain_id' => Mountain::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'summary' => fake()->sentence(),
            'min_days' => 6,
            'max_days' => 7,
            'difficulty' => 'challenging',
            'traffic' => 'moderate',
            'accommodation' => 'camping',
            'is_published' => true,
        ];
    }

    /**
     * A route with camps and a trail line, as the map and altitude profile need.
     */
    public function mapped(): static
    {
        return $this->state(fn () => [
            'waypoints' => [
                ['name' => 'Machame Gate', 'altitude' => 1800, 'lat' => -3.1735, 'lng' => 37.2392, 'kind' => 'gate'],
                ['name' => 'Machame Camp', 'altitude' => 2835, 'lat' => -3.0953, 'lng' => 37.2662, 'kind' => 'camp'],
                ['name' => 'Uhuru Peak', 'altitude' => 5895, 'lat' => -3.0764, 'lng' => 37.354, 'kind' => 'summit'],
            ],
            'track' => ['ascent' => [[[-3.1735, 37.2392], [-3.0953, 37.2662], [-3.0764, 37.354]]], 'descent' => []],
        ]);
    }
}
