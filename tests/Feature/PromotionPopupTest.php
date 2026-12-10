<?php

namespace Tests\Feature;

use App\Models\Promotion;
use App\Support\SiteImages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PromotionPopupTest extends TestCase
{
    use RefreshDatabase;

    protected function promotionWithPhoto(array $attributes = []): Promotion
    {
        $promotion = Promotion::factory()->create($attributes);
        $promotion->addMedia(UploadedFile::fake()->image('ndutu.jpg', 1600, 900))->toMediaCollection('image');

        return $promotion;
    }

    public function test_the_running_promotion_shows_in_the_visitors_language_with_its_photo(): void
    {
        $promotion = $this->promotionWithPhoto([
            'title' => ['en' => 'The Southern Serengeti calving season', 'fr' => 'La saison des naissances au sud du Serengeti'],
            'button_url' => '/destinations/southern-serengeti',
            'delay_seconds' => 8,
            'frequency_hours' => 24,
        ]);

        $this->get('/fr')
            ->assertOk()
            ->assertSee('data-promotion-popup="'.$promotion->id.'"', false)
            ->assertSee('data-frequency-hours="24"', false)
            ->assertSee('La saison des naissances au sud du Serengeti')
            ->assertSee('href="'.url('/fr/destinations/southern-serengeti').'"', false)
            ->assertSee('ndutu', false);
    }

    public function test_a_promotion_needs_a_photo_and_to_be_switched_on_and_in_its_dates(): void
    {
        Promotion::factory()->create(['title' => ['en' => 'No photo yet']]);
        $this->promotionWithPhoto(['title' => ['en' => 'Switched off'], 'is_active' => false]);
        $this->promotionWithPhoto(['title' => ['en' => 'Already over'], 'ends_at' => now()->subDay()]);
        $this->promotionWithPhoto(['title' => ['en' => 'Not yet'], 'starts_at' => now()->addDay()]);

        $this->assertNull(Promotion::current());
        $this->get('/en')->assertOk()->assertDontSee('data-promotion-popup', false);
    }

    public function test_the_highest_priority_promotion_wins(): void
    {
        $this->promotionWithPhoto(['priority' => 1]);
        $top = $this->promotionWithPhoto(['priority' => 5]);

        $this->assertTrue(Promotion::current()->is($top));
    }

}
