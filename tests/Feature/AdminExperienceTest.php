<?php

namespace Tests\Feature;

use App\Filament\Resources\Inquiries\InquiryResource;
use App\Filament\Resources\Tours\Pages\CreateTour;
use App\Filament\Resources\Tours\Pages\EditTour;
use App\Filament\Resources\Tours\Pages\ListTours;
use App\Livewire\MediaField;
use App\Livewire\MediaLibraryPicker;
use App\Models\Inquiry;
use App\Models\MediaLibraryEntry;
use App\Models\Tour;
use App\Models\User;
use App\Providers\Filament\AdminPanelProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminExperienceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['name' => 'Roger Smith']));
    }

    public function test_the_dashboard_greets_and_shows_shortcuts_figures_enquiries_and_translations(): void
    {
        Inquiry::query()->create(['full_name' => 'Ann Lee', 'email' => 'ann@example.com', 'message' => 'Hello']);

        $this->get('/admin')
            ->assertOk()
            ->assertSee(', Roger')
            ->assertSee('Write a blog post')
            ->assertSee('New enquiries')
            ->assertSee('Latest enquiries')
            ->assertSee('Ann Lee')
            ->assertSee('Translations');
    }

    public function test_the_sidebar_is_grouped_by_task_in_order(): void
    {
        $html = $this->get('/admin')->assertOk()->getContent();
        preg_match_all('/class="fi-sidebar-group-label"[^>]*>\s*(.*?)\s*</s', $html, $matches);

        $this->assertSame(AdminPanelProvider::NAVIGATION_GROUPS, array_map(fn (string $label) => html_entity_decode(trim($label)), $matches[1]));
        $this->assertStringContainsString('Lodges &amp; Camps', $html);
    }

    public function test_new_enquiries_are_counted_in_the_menu(): void
    {
        Inquiry::query()->create(['full_name' => 'Ann Lee', 'email' => 'ann@example.com', 'message' => 'Hello']);
        Inquiry::query()->create(['full_name' => 'Bo Ray', 'email' => 'bo@example.com', 'message' => 'Hi', 'status' => 'contacted']);

        $this->assertSame('1', InquiryResource::getNavigationBadge());
    }

    public function test_content_lists_show_which_languages_are_translated(): void
    {
        $tour = Tour::factory()->create(['name' => ['en' => 'Serengeti', 'fr' => 'Serengeti'], 'overview' => ['en' => '<p>Text</p>', 'fr' => '<p>Texte</p>']]);

        Livewire::test(ListTours::class)
            ->assertTableColumnStateSet('languages', ['fr:1', 'de:0', 'es:0'], $tour);
    }

    public function test_long_forms_are_split_into_tabs(): void
    {
        $tour = Tour::factory()->create();

        Livewire::test(EditTour::class, ['record' => $tour->getRouteKey()])
            ->assertSee('Details')
            ->assertSee('Content')
            ->assertSee('Photos')
            ->assertSee('SEO');
    }

    public function test_images_can_be_chosen_before_a_new_tour_is_saved(): void
    {
        Storage::fake('public');
        $photo = MediaLibraryEntry::singleton()->addMedia(UploadedFile::fake()->image('lions.jpg', 800, 600))->toMediaCollection('library', 'public');

        Livewire::test(MediaLibraryPicker::class, ['targetType' => Tour::class, 'targetId' => 0, 'targetCollection' => 'featured_image'])
            ->call('choose', $photo->id)
            ->assertDispatched('media-pending', type: Tour::class, collection: 'featured_image', mediaId: $photo->id);

        Livewire::test(CreateTour::class)
            ->dispatch('media-pending', type: Tour::class, collection: 'featured_image', mediaId: $photo->id)
            ->fillForm(['name' => 'Ndutu Calving Safari', 'slug' => 'ndutu-calving-safari', 'type' => 'safari'])
            ->call('create')
            ->assertHasNoFormErrors();

        $tour = Tour::query()->where('slug', 'ndutu-calving-safari')->firstOrFail();
        $this->assertSame('lions', $tour->getFirstMedia('featured_image')?->name);
    }

    public function test_alt_text_is_edited_in_the_image_field(): void
    {
        Storage::fake('public');
        $tour = Tour::factory()->create();
        $media = $tour->addMedia(UploadedFile::fake()->image('elephants.jpg'))->toMediaCollection('featured_image', 'public');

        Livewire::test(MediaField::class, ['targetType' => Tour::class, 'targetId' => $tour->id, 'collection' => 'featured_image'])
            ->assertSee('Add alt text')
            ->call('editAlt', $media->id)
            ->set('altText', 'Elephants crossing the Tarangire River')
            ->call('saveAlt')
            ->assertSee('Elephants crossing the Tarangire River');

        $this->assertSame('Elephants crossing the Tarangire River', $media->fresh()->getCustomProperty('alt_text'));
    }

    public function test_rich_text_editors_insert_images_from_the_media_library(): void
    {
        $tour = Tour::factory()->create();

        Livewire::test(EditTour::class, ['record' => $tour->getRouteKey()])
            ->assertSee("mountAction('mediaLibrary'", false);
    }
}
