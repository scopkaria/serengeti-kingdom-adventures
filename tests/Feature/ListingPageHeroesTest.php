<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageDestinationsPage;
use App\Filament\Pages\ManageToursPages;
use App\Livewire\ToursGrid;
use App\Models\Setting;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ListingPageHeroesTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_tours_page_shows_its_own_hero_and_seo_title(): void
    {
        foreach (['tours.index' => 'tours_safari', 'trekking.index' => 'tours_trekking', 'zanzibar.index' => 'tours_zanzibar'] as $route => $prefix) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee(ManageToursPages::defaults()["{$prefix}_hero_heading"])
                ->assertSee('<title>'.e(ManageToursPages::defaults()["{$prefix}_seo_title"]), false);
        }
    }

    public function test_tours_hero_can_be_edited_in_the_admin(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageToursPages::class)
            ->fillForm(['tours_trekking_hero_heading' => 'Summit Kilimanjaro With Us'])
            ->call('save');

        $this->get(route('trekking.index'))->assertSee('Summit Kilimanjaro With Us');
        $this->get(route('tours.index'))->assertDontSee('Summit Kilimanjaro With Us');
    }

    public function test_destinations_hero_content_and_photo_can_be_edited(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageDestinationsPage::class)
            ->fillForm(['destinations_hero_text' => 'The places our guides know best.'])
            ->call('save');
        $media = Setting::branding()->addMedia(UploadedFile::fake()->image('hero.jpg'))->toMediaCollection('destinations_hero', 'public');

        $this->get(route('destinations.index'))
            ->assertOk()
            ->assertSee('The places our guides know best.')
            ->assertSee($media->getUrl('hero'), false);
    }

    public function test_hero_text_can_be_translated_and_falls_back_to_english(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageToursPages::class)
            ->call('switchLocale', 'fr')
            ->assertFormSet(['tours_safari_hero_heading' => null])
            ->fillForm(['tours_safari_hero_heading' => 'Safaris en Tanzanie'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/fr/tours')->assertOk()->assertSee('Safaris en Tanzanie');
        $this->get('/en/tours')->assertOk()->assertSee(ManageToursPages::defaults()['tours_safari_hero_heading']);
        $this->get('/de/tours')->assertOk()->assertSee(ManageToursPages::defaults()['tours_safari_hero_heading']);
    }

    public function test_tours_grid_loads_more_with_a_button(): void
    {
        Tour::factory()->count(13)->create(['type' => 'safari', 'is_published' => true]);

        Livewire::test(ToursGrid::class, ['types' => ['safari']])
            ->assertSee('Load More Itineraries')
            ->call('loadMore')
            ->assertViewHas('tours', fn ($tours) => $tours->count() === 13)
            ->assertDontSee('Load More Itineraries');
    }
}
