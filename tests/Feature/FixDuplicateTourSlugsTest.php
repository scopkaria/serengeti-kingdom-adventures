<?php

namespace Tests\Feature;

use App\Models\Redirect;
use App\Models\Tour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FixDuplicateTourSlugsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_restores_the_clean_slug_when_a_dash_two_duplicate_is_squatting_on_it(): void
    {
        $tour = Tour::factory()->create(['slug' => 'west-kilimanjaro-safari-tour-2', 'type' => 'safari', 'is_published' => true]);
        Redirect::create(['from_path' => '/tours/west-kilimanjaro-safari-tour', 'to_path' => '/tours', 'status_code' => 301]);

        $this->get('/tours/west-kilimanjaro-safari-tour')->assertRedirect('/en/tours');

        $this->artisan('tours:fix-duplicate-slugs')->assertSuccessful();

        $this->assertSame('west-kilimanjaro-safari-tour', $tour->fresh()->slug);

        // The stale redirect itself is a separate, already-fixed concern
        // (redirects:prune-colliding) — running both together is what actually
        // restores the clean URL end to end.
        $this->artisan('redirects:prune-colliding')->assertSuccessful();
        $this->get(route('tours.show', 'west-kilimanjaro-safari-tour'))->assertOk();
    }

    public function test_it_leaves_a_tour_alone_when_its_clean_slug_is_not_taken_by_anything(): void
    {
        $tour = Tour::factory()->create(['slug' => 'west-kilimanjaro-safari-tour', 'type' => 'safari', 'is_published' => true]);

        $this->artisan('tours:fix-duplicate-slugs')->assertSuccessful();

        $this->assertSame('west-kilimanjaro-safari-tour', $tour->fresh()->slug);
    }

    public function test_it_is_safe_to_run_when_nothing_needs_fixing(): void
    {
        $this->artisan('tours:fix-duplicate-slugs')->assertSuccessful();

        $this->assertSame(0, Tour::count());
    }
}
