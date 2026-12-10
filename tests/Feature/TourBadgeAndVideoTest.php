<?php

namespace Tests\Feature;

use App\Models\Tour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TourBadgeAndVideoTest extends TestCase
{
    use RefreshDatabase;

    protected const REEL = 'https://www.instagram.com/reel/DeAEzJPO1Dv/';

    public function test_video_links_become_embeddable_players(): void
    {
        $tour = new Tour;

        $tour->video_url = 'https://www.instagram.com/reel/DeAEzJPO1Dv/?xtok=aXJ6dHdqMWRpMGRn';
        $this->assertSame('https://www.instagram.com/reel/DeAEzJPO1Dv/embed/', $tour->videoEmbedUrl());
        $this->assertTrue($tour->videoIsPortrait());

        $tour->video_url = 'https://youtu.be/dQw4w9WgXcQ';
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', $tour->videoEmbedUrl());
        $this->assertFalse($tour->videoIsPortrait());

        $tour->video_url = 'https://example.com/video';
        $this->assertNull($tour->videoEmbedUrl());
    }

    public function test_a_new_tour_has_a_badge_in_the_menu_on_its_card_and_page(): void
    {
        $new = Tour::factory()->create(['type' => 'safari', 'name' => 'Pedal Safari', 'is_published' => true, 'is_new' => true]);
        Tour::factory()->create(['type' => 'safari', 'name' => 'Classic Safari', 'is_published' => true, 'is_new' => false]);

        $this->get(route('tours.index'))->assertOk()->assertSeeInOrder(['Pedal Safari', 'New']);
        $this->get(route('tours.show', $new->slug))->assertOk()->assertSee('>New</span>', false);

        $new->update(['is_new' => false]);

        $this->get(route('tours.show', $new->slug))->assertOk()->assertDontSee('>New</span>', false);
    }

    public function test_the_video_link_plays_only_after_a_click(): void
    {
        $tour = Tour::factory()->create(['type' => 'safari', 'is_published' => true, 'video_url' => self::REEL]);

        $this->get(route('tours.show', $tour->slug))
            ->assertOk()
            ->assertSee('Watch the Tour')
            ->assertSee('data-tour-video-embed', false)
            ->assertSee('<template x-if="open">', false)
            ->assertSee('https://www.instagram.com/reel/DeAEzJPO1Dv/embed/', false);
    }

    public function test_a_video_file_from_the_media_library_is_shown_instead_of_the_link(): void
    {
        Storage::fake('public');
        $tour = Tour::factory()->create(['type' => 'safari', 'is_published' => true, 'video_url' => self::REEL]);
        $tour->addMedia(UploadedFile::fake()->create('bike-tour.mp4', 100, 'video/mp4'))->toMediaCollection('video');

        $this->get(route('tours.show', $tour->slug))
            ->assertOk()
            ->assertSee('data-tour-video', false)
            ->assertSee('bike-tour.mp4')
            ->assertDontSee('data-tour-video-embed', false);
    }
}
