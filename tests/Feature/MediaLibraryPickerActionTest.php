<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageSettings;
use App\Filament\Resources\Tours\Pages\EditTour;
use App\Livewire\MediaField;
use App\Livewire\MediaLibraryPicker;
use App\Models\MediaLibraryEntry;
use App\Models\Setting;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MediaLibraryPickerActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_image_fields_show_select_upload_buttons_on_edit_pages(): void
    {
        $this->actingAs(User::factory()->create());

        $tour = Tour::factory()->create(['type' => 'safari']);

        Livewire::test(EditTour::class, ['record' => $tour->getRouteKey()])
            ->assertSee('Select or upload featured image')
            ->assertSee('Add images');
    }

    public function test_logo_field_lives_inside_the_settings_form(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageSettings::class)
            ->assertSee('Select or upload logo')
            ->assertSee('No image selected');
    }

    public function test_media_field_shows_the_current_image_and_can_remove_or_change_it(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $branding = Setting::branding();
        $media = $branding->addMedia(UploadedFile::fake()->image('logo.png'))->toMediaCollection('logo', 'public');

        Livewire::test(MediaField::class, [
            'targetType' => Setting::class,
            'targetId' => $branding->id,
            'collection' => 'logo',
            'label' => 'Logo',
        ])
            ->assertSee('Change logo')
            ->assertSee('Remove')
            ->call('openPicker')
            ->assertSet('pickerOpen', true)
            ->dispatch('media-picked', type: Setting::class, id: $branding->id, collection: 'logo')
            ->assertSet('pickerOpen', false)
            ->call('remove', $media->id)
            ->assertSee('Select or upload logo');

        $this->assertCount(0, $branding->fresh()->getMedia('logo'));
    }

    public function test_an_image_must_be_selected_before_it_is_applied(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $library = MediaLibraryEntry::singleton();
        $media = $library->addMedia(UploadedFile::fake()->image('logo.png'))->toMediaCollection('library', 'public');
        $branding = Setting::branding();

        Livewire::test(MediaLibraryPicker::class, [
            'targetType' => Setting::class,
            'targetId' => $branding->id,
            'targetCollection' => 'logo',
        ])
            ->call('confirm')
            ->assertSet('selectedId', null);

        $this->assertCount(0, $branding->fresh()->getMedia('logo'));

        Livewire::test(MediaLibraryPicker::class, [
            'targetType' => Setting::class,
            'targetId' => $branding->id,
            'targetCollection' => 'logo',
        ])
            ->call('select', $media->id)
            ->assertSet('selectedId', $media->id)
            ->call('confirm');

        $this->assertCount(1, $branding->fresh()->getMedia('logo'));
    }

    public function test_files_can_be_uploaded_from_inside_the_picker(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $branding = Setting::branding();

        Livewire::test(MediaLibraryPicker::class, [
            'targetType' => Setting::class,
            'targetId' => $branding->id,
            'targetCollection' => 'logo',
        ])->set('uploads', [UploadedFile::fake()->image('new-photo.jpg')]);

        $this->assertCount(1, MediaLibraryEntry::singleton()->getMedia('library'));
    }
}
