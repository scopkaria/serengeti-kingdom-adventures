<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Redirect;
use App\Models\Tour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PruneCollidingRedirectsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_deletes_a_redirect_that_now_traps_a_real_tour_behind_its_own_url(): void
    {
        $tour = Tour::factory()->create(['slug' => 'west-kilimanjaro-safari-tour', 'type' => 'safari', 'is_published' => true]);
        Redirect::create(['from_path' => '/tours/west-kilimanjaro-safari-tour', 'to_path' => '/tours', 'status_code' => 301]);

        $this->get('/tours/'.$tour->slug)->assertRedirect('/en/tours');

        $this->artisan('redirects:prune-colliding')->assertSuccessful();

        $this->assertDatabaseMissing('redirects', ['from_path' => '/tours/west-kilimanjaro-safari-tour']);
        $this->get(route('tours.show', $tour->slug))->assertOk();
    }

    public function test_it_leaves_genuinely_dead_redirects_alone(): void
    {
        Redirect::create(['from_path' => '/tours/a-tour-that-no-longer-exists', 'to_path' => '/tours', 'status_code' => 301]);

        $this->artisan('redirects:prune-colliding')->assertSuccessful();

        $this->assertDatabaseHas('redirects', ['from_path' => '/tours/a-tour-that-no-longer-exists']);
    }

    public function test_it_checks_the_right_tour_type_for_trekking_and_zanzibar_paths(): void
    {
        $trek = Tour::factory()->create(['slug' => 'kilimanjaro-mountain-tour', 'type' => 'trekking', 'is_published' => true]);
        Redirect::create(['from_path' => '/trekking/kilimanjaro-mountain-tour', 'to_path' => '/trekking', 'status_code' => 301]);

        // A safari-type tour with the same slug should not be treated as a match.
        Redirect::create(['from_path' => '/tours/kilimanjaro-mountain-tour', 'to_path' => '/tours', 'status_code' => 301]);

        $this->artisan('redirects:prune-colliding')->assertSuccessful();

        $this->assertDatabaseMissing('redirects', ['from_path' => '/trekking/kilimanjaro-mountain-tour']);
        $this->assertDatabaseHas('redirects', ['from_path' => '/tours/kilimanjaro-mountain-tour']);
        $this->get(route('trekking.show', $trek->slug))->assertOk();
    }

    public function test_it_also_covers_destinations(): void
    {
        $destination = Destination::factory()->create(['slug' => 'lake-eyasi', 'is_published' => true]);
        Redirect::create(['from_path' => '/destinations/lake-eyasi', 'to_path' => '/destinations', 'status_code' => 301]);

        $this->artisan('redirects:prune-colliding')->assertSuccessful();

        $this->get(route('destinations.show', $destination->slug))->assertOk();
    }
}
