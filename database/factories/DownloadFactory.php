<?php

namespace Database\Factories;

use App\Models\Download;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Download>
 */
class DownloadFactory extends Factory
{
    /**
     * Published and linking to a hosted file; tests upload a file where they need one.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => ucfirst($this->faker->unique()->words(3, true)),
            'description' => $this->faker->sentence(12),
            'category' => 'photos',
            'external_url' => 'https://example.com/files/'.$this->faker->uuid().'.zip',
            'is_published' => true,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(['is_published' => false]);
    }
}
