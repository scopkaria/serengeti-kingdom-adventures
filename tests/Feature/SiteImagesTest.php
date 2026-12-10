<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageSiteImages;
use App\Livewire\MediaLibraryPicker;
use App\Models\MediaLibraryEntry;
use App\Models\Setting;
use App\Models\User;
use App\Support\MediaPreview;
use App\Support\SiteImages;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class SiteImagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        SiteImages::flush();
    }

    protected function libraryVideo(string $name = 'Elephants below Kilimanjaro'): Media
    {
        $entry = MediaLibraryEntry::singleton();
        $poster = $entry->addMedia(UploadedFile::fake()->image('poster.jpg', 1200, 700))->toMediaCollection('library');

        $video = $entry->addMedia(UploadedFile::fake()->create('herd.mp4', 200, 'video/mp4'))
            ->usingName($name)
            ->withCustomProperties(['alt_text' => $name, 'poster_id' => $poster->id])
            ->toMediaCollection('library');

        // A fake upload has no real video bytes, so its type is set as a real MP4's would be.
        $video->forceFill(['mime_type' => 'video/mp4'])->save();

        return $video;
    }

    public function test_a_chosen_slot_photo_replaces_the_fallback_on_the_page(): void
    {
        Setting::branding()->addMedia(UploadedFile::fake()->image('contact.jpg', 1800, 1000))->toMediaCollection('contact_hero');
        SiteImages::flush();

        $this->assertStringContainsString('contact', (string) SiteImages::url('contact_hero'));
        $this->assertSame('fallback.jpg', SiteImages::url('about_hero', 'hero', 'fallback.jpg'));
    }

    public function test_every_slot_is_a_media_collection_on_the_branding_setting(): void
    {
        $registered = collect(Setting::branding()->getRegisteredMediaCollections())->pluck('name');

        foreach (array_keys(SiteImages::SLOTS) as $key) {
            $this->assertContains($key, $registered, "Slot {$key} is not a media collection");
        }
    }

    public function test_the_site_images_page_lists_every_section(): void
    {
        $this->actingAs(User::factory()->create());

        $page = Livewire::test(ManageSiteImages::class)->assertOk();

        foreach (array_keys(SiteImages::sections()) as $section) {
            $page->assertSee($section);
        }
    }

    public function test_a_video_shows_its_poster_as_its_preview(): void
    {
        $video = $this->libraryVideo();

        $this->assertTrue(MediaPreview::isVideo($video));
        $this->assertStringContainsString('poster', (string) MediaPreview::url($video));
    }

    public function test_the_video_picker_lists_only_videos_and_puts_one_in_a_slot(): void
    {
        $this->actingAs(User::factory()->create());
        $video = $this->libraryVideo();
        $branding = Setting::branding();

        Livewire::test(MediaLibraryPicker::class, [
            'targetType' => Setting::class,
            'targetId' => $branding->id,
            'targetCollection' => 'home_hero_video',
            'accept' => 'video',
        ])
            ->assertSee('Elephants below Kilimanjaro')
            ->assertDontSee('poster.jpg')
            ->call('choose', $video->id);

        $copy = $branding->fresh()->getFirstMedia('home_hero_video');
        $this->assertSame('herd.mp4', $copy->file_name);
        $this->assertSame($video->getCustomProperty('poster_id'), $copy->getCustomProperty('poster_id'));
    }

    public function test_the_image_picker_does_not_offer_or_accept_videos(): void
    {
        $this->actingAs(User::factory()->create());
        $video = $this->libraryVideo();
        $branding = Setting::branding();

        $picker = Livewire::test(MediaLibraryPicker::class, [
            'targetType' => Setting::class,
            'targetId' => $branding->id,
            'targetCollection' => 'home_hero',
        ]);

        $picker
            ->assertDontSee('Elephants below Kilimanjaro');

        $this->expectException(ModelNotFoundException::class);

        $picker->call('choose', $video->id);
    }

    public function test_the_homepage_plays_the_hero_video_and_the_videos_section(): void
    {
        $video = $this->libraryVideo('A herd at golden hour');
        $branding = Setting::branding();
        $video->copy($branding, 'home_hero_video');
        $video->copy($branding, 'home_videos');
        SiteImages::flush();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-hero-video', false)
            ->assertSee('data-home-videos', false)
            ->assertSee('A herd at golden hour')
            ->assertSee('See Tanzania Through Our Lens');
    }

    public function test_the_videos_section_can_be_hidden_and_is_absent_without_videos(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('data-home-videos', false)->assertDontSee('data-hero-video', false);

        $video = $this->libraryVideo();
        $video->copy(Setting::branding(), 'home_videos');
        SiteImages::flush();
        Setting::set('home_show_videos', false);

        $this->get(route('home'))->assertOk()->assertDontSee('data-home-videos', false);
    }
}
