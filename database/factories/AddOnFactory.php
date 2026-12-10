<?php

namespace Database\Factories;

use App\Models\AddOn;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AddOn>
 */
class AddOnFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ucfirst($this->faker->unique()->words(3, true)),
            'summary' => $this->faker->sentence(12),
            'description' => '<p>'.$this->faker->paragraph().'</p>',
            'price_from' => 750,
            'price_to' => 2000,
            'is_published' => true,
        ];
    }
}
