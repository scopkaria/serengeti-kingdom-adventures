<?php

namespace Database\Factories;

use App\Models\Culture;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Culture>
 */
class CultureFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->lastName().' people',
            'tagline' => $this->faker->sentence(),
            'summary' => $this->faker->sentence(12),
            'description' => '<p>'.$this->faker->paragraph().'</p>',
            'key_facts' => [['label' => 'Region', 'value' => 'Northern Tanzania']],
            'is_published' => true,
        ];
    }
}
