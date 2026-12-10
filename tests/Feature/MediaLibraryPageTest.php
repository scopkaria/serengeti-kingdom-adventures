<?php

namespace Tests\Feature;

use App\Filament\Pages\UploadMedia;
use App\Filament\Resources\MediaLibraryItems\Pages\ListMediaLibraryItems;
use App\Models\MediaLibraryEntry;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class MediaLibraryPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_grid_view_lists_media(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $tour = Tour::factory()->create(['type' => 'safari']);
        $tour->addMedia(UploadedFile::fake()->image('lion.jpg'))->toMediaCollection('featured_image');

        Livewire::test(ListMediaLibraryItems::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords(Media::all());
    }

    public function test_grid_view_search_finds_media_by_name(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $tour = Tour::factory()->create(['type' => 'safari']);
        $lion = $tour->addMedia(UploadedFile::fake()->image('lion.jpg'))->toMediaCollection('featured_image');
        $elephant = $tour->addMedia(UploadedFile::fake()->image('elephant.jpg'))->toMediaCollection('gallery');

        Livewire::test(ListMediaLibraryItems::class)
            ->set('search', 'lion')
            ->assertCanSeeTableRecords([$lion])
            ->assertCanNotSeeTableRecords([$elephant]);
    }

    public function test_can_switch_to_list_view(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        Livewire::test(ListMediaLibraryItems::class)
            ->set('viewMode', 'list')
            ->assertSuccessful()
            ->assertSet('viewMode', 'list');
    }

    public function test_unattached_filter_shows_only_library_uploads(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $tour = Tour::factory()->create(['type' => 'safari']);
        $tour->addMedia(UploadedFile::fake()->image('lion.jpg'))->toMediaCollection('featured_image');

        $library = MediaLibraryEntry::singleton();
        $library->addMedia(UploadedFile::fake()->image('unattached.jpg'))->toMediaCollection('library');

        Livewire::test(ListMediaLibraryItems::class)
            ->set('mediaType', 'unattached')
            ->assertCanSeeTableRecords($library->fresh()->getMedia('library'))
            ->assertCanNotSeeTableRecords($tour->fresh()->getMedia('featured_image'));
    }

    public function test_uploading_from_the_add_new_page_attaches_immediately_without_a_submit_step(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $file = UploadedFile::fake()->image('brochure-cover.jpg');

        Livewire::test(UploadMedia::class)
            ->set('uploads', [$file])
            ->assertSet('uploads', []);

        $this->assertCount(1, MediaLibraryEntry::singleton()->fresh()->getMedia('library'));
    }

    public function test_multiple_files_can_be_uploaded_at_once_and_appear_in_the_recent_grid(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        Livewire::test(UploadMedia::class)
            ->set('uploads', [
                UploadedFile::fake()->image('one.jpg'),
                UploadedFile::fake()->image('two.jpg'),
            ])
            ->assertSee('one')
            ->assertSee('two')
            ->assertDontSee('Nothing uploaded yet');

        $this->assertCount(2, MediaLibraryEntry::singleton()->fresh()->getMedia('library'));
    }

    public function test_can_edit_media_title_and_alt_text(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $library = MediaLibraryEntry::singleton();
        $media = $library->addMedia(UploadedFile::fake()->image('camp.jpg'))->toMediaCollection('library');

        Livewire::test(ListMediaLibraryItems::class)
            ->callTableAction('edit', $media, data: [
                'name' => 'Serengeti tented camp',
                'alt_text' => 'Tented camp at sunset in the Serengeti',
                'caption' => 'Our flagship camp',
                'description' => 'A detailed description.',
            ]);

        $media->refresh();

        $this->assertSame('Serengeti tented camp', $media->name);
        $this->assertSame('Tented camp at sunset in the Serengeti', $media->getCustomProperty('alt_text'));
        $this->assertSame('Our flagship camp', $media->getCustomProperty('caption'));
    }

    public function test_can_delete_media_via_the_edit_action(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $library = MediaLibraryEntry::singleton();
        $media = $library->addMedia(UploadedFile::fake()->image('old-logo.jpg'))->toMediaCollection('library');

        Livewire::test(ListMediaLibraryItems::class)
            ->callTableAction('edit', $media, arguments: ['delete' => true]);

        $this->assertModelMissing($media);
    }
}
