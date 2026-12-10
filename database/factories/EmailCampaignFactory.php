<?php

namespace Database\Factories;

use App\Models\EmailCampaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmailCampaign>
 */
class EmailCampaignFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subject' => $this->faker->sentence(6),
            'heading' => $this->faker->sentence(4),
            'body' => '<p>'.$this->faker->paragraph().'</p>',
            'button_text' => 'Plan My Safari',
            'button_url' => '/plan-safari',
        ];
    }
}
