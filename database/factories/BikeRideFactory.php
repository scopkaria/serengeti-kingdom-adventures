<?php

namespace Database\Factories;

use App\Models\BikeRide;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BikeRide>
 */
class BikeRideFactory extends Factory
{
    protected $model = BikeRide::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->city().' Bike Ride',
            'type' => BikeRide::TYPE,
            'is_published' => true,
            'ride' => [
                'distance_km' => 12,
                'hours_min' => 1.5,
                'hours_max' => 2,
                'difficulty' => 'easy',
                'track' => ['ascent' => [[[-3.38, 36.78], [-3.39, 36.79]]], 'descent' => []],
                'waypoints' => [
                    ['name' => 'Start', 'lat' => -3.38, 'lng' => 36.78, 'altitude' => 1290, 'kind' => 'gate'],
                    ['name' => 'Lakeside', 'lat' => -3.385, 'lng' => 36.785, 'altitude' => 1260, 'kind' => 'landmark'],
                    ['name' => 'Finish', 'lat' => -3.39, 'lng' => 36.79, 'altitude' => 1280, 'kind' => 'gate'],
                ],
            ],
        ];
    }
}
