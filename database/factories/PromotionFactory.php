<?php

namespace Database\Factories;

use App\Models\Promotion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Promotion>
 */
class PromotionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->words(3, true),
            'eyebrow' => ['en' => 'Limited offer'],
            'title' => ['en' => $this->faker->sentence(4)],
            'text' => ['en' => $this->faker->sentence(16)],
            'button_text' => ['en' => 'Find Out More'],
            'button_url' => '/plan-safari',
            'is_active' => true,
        ];
    }
}
