<?php

namespace Tests\Feature;

use App\Models\Accommodation;
use App\Models\Destination;
use App\Models\Tour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccommodationShowPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_lodge_page_shows_details_amenities_nearby_stays_and_tours_with_structured_data(): void
    {
        $destination = Destination::factory()->create(['name' => 'Ngorongoro Crater', 'tagline' => 'A collapsed volcano full of wildlife.']);
        $lodge = Accommodation::create([
            'name' => 'Ngorongoro Coffee Lodge',
            'destination_id' => $destination->id,
            'description' => '<p>Cottages on a coffee estate.</p>',
            'amenities' => ['Swimming pool', 'Spa'],
            'is_published' => true,
        ]);
        Accommodation::create(['name' => 'Kitela Lodge', 'destination_id' => $destination->id, 'is_published' => true]);
        Accommodation::create(['name' => 'Hidden Lodge', 'destination_id' => $destination->id, 'is_published' => false]);
        $tour = Tour::factory()->create(['name' => 'Crater Classic', 'type' => 'safari', 'is_published' => true]);
        $tour->destinations()->attach($destination);

        $this->get(route('accommodation.show', $lodge->slug))
            ->assertOk()
            ->assertSee('Cottages on a coffee estate.')
            ->assertSee('Swimming pool')
            ->assertSee('A collapsed volcano full of wildlife.')
            ->assertSee('Kitela Lodge')
            ->assertDontSee('Hidden Lodge')
            ->assertSee('Crater Classic')
            ->assertSee('"@type":"LodgingBusiness"', false);
    }

    public function test_unpublished_lodges_are_not_found(): void
    {
        $lodge = Accommodation::create(['name' => 'Closed Camp', 'is_published' => false]);

        $this->get(route('accommodation.show', $lodge->slug))->assertNotFound();
    }
}
