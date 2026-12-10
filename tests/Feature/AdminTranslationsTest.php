<?php

namespace Tests\Feature;

use App\Filament\Resources\Destinations\Pages\EditDestination;
use App\Filament\Resources\Tours\Pages\EditTour;
use App\Models\Destination;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTranslationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_destination_can_be_edited_in_french_without_touching_the_english(): void
    {
        $this->actingAs(User::factory()->create());

        $destination = Destination::factory()->create([
            'name' => 'Lake Natron',
            'tagline' => 'A red soda lake.',
            'faqs' => [['question' => 'When to go?', 'answer' => 'June to December.']],
        ]);

        Livewire::test(EditDestination::class, ['record' => $destination->getRouteKey()])
            ->set('activeLocale', 'fr')
            ->fillForm([
                'name' => 'Lac Natron',
                'tagline' => 'Un lac de soude rouge.',
                'faqs' => [['question' => 'Quand partir ?', 'answer' => 'De juin à décembre.']],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $destination->refresh();

        $this->assertSame('Lake Natron', $destination->getTranslation('name', 'en'));
        $this->assertSame('Lac Natron', $destination->getTranslation('name', 'fr'));
        $this->assertSame('A red soda lake.', $destination->getTranslation('tagline', 'en'));
        $this->assertSame('When to go?', $destination->getTranslation('faqs', 'en')[0]['question']);
        $this->assertSame('Quand partir ?', array_values($destination->getTranslation('faqs', 'fr'))[0]['question']);
    }

    public function test_a_tour_itinerary_can_be_translated_per_language(): void
    {
        $this->actingAs(User::factory()->create());

        $tour = Tour::factory()->create([
            'name' => 'Serengeti Safari',
            'itinerary' => [['day' => 1, 'title' => 'Arrive in Arusha', 'description' => '<p>Welcome.</p>']],
        ]);

        Livewire::test(EditTour::class, ['record' => $tour->getRouteKey()])
            ->set('activeLocale', 'de')
            ->fillForm([
                'name' => 'Serengeti-Safari',
                'itinerary' => [['day' => 1, 'title' => 'Ankunft in Arusha', 'description' => '<p>Willkommen.</p>']],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $tour->refresh();

        $this->assertSame('Arrive in Arusha', $tour->getTranslation('itinerary', 'en')[0]['title']);
        $this->assertSame('Ankunft in Arusha', array_values($tour->getTranslation('itinerary', 'de'))[0]['title']);
        $this->assertSame('Serengeti Safari', $tour->getTranslation('name', 'en'));
    }

    public function test_public_pages_show_the_translation_and_fall_back_to_english(): void
    {
        $destination = Destination::factory()->create(['name' => 'Lake Natron', 'slug' => 'lake-natron', 'tagline' => 'A red soda lake.']);
        $destination->setTranslation('name', 'fr', 'Lac Natron')->save();

        $this->get('/fr/destinations/lake-natron')->assertOk()->assertSee('Lac Natron')->assertSee('A red soda lake.');
        $this->get('/en/destinations/lake-natron')->assertOk()->assertSee('Lake Natron')->assertDontSee('Lac Natron');
    }
}
