<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageAccommodationPage;
use App\Livewire\AccommodationGrid;
use App\Models\Accommodation;
use App\Models\Destination;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AccommodationPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_hero_content_can_be_edited_in_the_admin_and_shows_on_the_page(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageAccommodationPage::class)
            ->assertFormSet(['accommodation_hero_heading' => ManageAccommodationPage::defaults()['accommodation_hero_heading']])
            ->fillForm([
                'accommodation_hero_heading' => 'Where the Bush Meets Comfort',
                'accommodation_hero_text' => 'Camps chosen by our guides.',
            ])
            ->call('save');

        $this->get(route('accommodation.index'))
            ->assertOk()
            ->assertSee('Where the Bush Meets Comfort')
            ->assertSee('Camps chosen by our guides.')
            ->assertSeeLivewire(AccommodationGrid::class);
    }

}
