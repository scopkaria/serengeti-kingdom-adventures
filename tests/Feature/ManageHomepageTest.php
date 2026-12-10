<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageHomepage;
use App\Models\BlogPost;
use App\Models\Setting;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ManageHomepageTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_content_can_be_saved(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageHomepage::class)
            ->fillForm(['home_hero_heading' => 'Custom Tanzania Heading'])
            ->call('save');

        $this->assertSame('Custom Tanzania Heading', Setting::get('home_hero_heading'));
    }

    public function test_homepage_form_is_prefilled_with_defaults(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageHomepage::class)
            ->assertFormSet(['home_hero_heading' => ManageHomepage::defaults()['home_hero_heading']]);
    }

    public function test_home_page_renders_with_saved_content(): void
    {
        Setting::set('home_hero_heading', 'Saved Custom Heading');

        $response = $this->get('/en');

        $response->assertOk();
        $response->assertSee('Saved Custom Heading');
    }

    public function test_signature_journeys_section_shows_its_editable_description_without_the_old_tab(): void
    {
        Tour::factory()->create(['type' => 'safari', 'is_published' => true]);
        Setting::set('home_journeys_description', 'Our handpicked Tanzania safaris.');

        $this->get('/en')
            ->assertOk()
            ->assertSee('Kingdom Journeys')
            ->assertSee('Our handpicked Tanzania safaris.')
            ->assertDontSee('Iconic Destinations, Elevated');
    }

    public function test_get_inspired_slider_shows_the_nine_latest_published_posts(): void
    {
        foreach (range(1, 10) as $day) {
            BlogPost::create([
                'title' => "Safari Story {$day}",
                'body' => 'Body',
                'is_published' => true,
                'published_at' => now()->subDays($day),
            ]);
        }

        $this->get('/en')
            ->assertOk()
            ->assertSee('Safari Story 1')
            ->assertSee('Safari Story 9')
            ->assertDontSee('Safari Story 10')
            ->assertSee('Next articles');
    }

    public function test_the_intro_photo_field_is_editable_and_shows_on_the_homepage(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageHomepage::class)->assertSee('Select or upload intro photo');

        $media = Setting::branding()->addMedia(UploadedFile::fake()->image('intro.jpg'))->toMediaCollection('home_intro', 'public');

        $this->get('/en')->assertOk()->assertSee($media->getUrl('hero'), false);
    }

    public function test_the_intro_section_falls_back_to_a_tour_photo_until_one_is_uploaded(): void
    {
        Storage::fake('public');

        $tour = Tour::factory()->create(['type' => 'safari', 'is_published' => true]);
        $media = $tour->addMedia(UploadedFile::fake()->image('fallback.jpg'))->toMediaCollection('featured_image', 'public');

        $this->get('/en')->assertOk()->assertSee($media->getUrl('hero'), false);
    }
}
