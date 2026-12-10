<?php

namespace Tests\Feature;

use App\Filament\Resources\MountainRoutes\Pages\EditMountainRoute;
use App\Models\Mountain;
use App\Models\MountainRoute;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MountainPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_index_lists_published_mountains_with_their_heights(): void
    {
        Mountain::factory()->create(['name' => 'Mount Kilimanjaro', 'slug' => 'kilimanjaro', 'elevation_m' => 5895]);
        Mountain::factory()->create(['name' => 'Hidden Peak', 'is_published' => false]);

        $this->get('/en/mountains')
            ->assertOk()
            ->assertSee('Mount Kilimanjaro')
            ->assertSee('5,895 m')
            ->assertDontSee('Hidden Peak')
            ->assertSee(route('mountains.show', 'kilimanjaro'));
    }

    public function test_a_mountain_page_shows_its_routes_comparison_and_faq_schema(): void
    {
        $mountain = Mountain::factory()->create([
            'name' => 'Mount Kilimanjaro',
            'slug' => 'kilimanjaro',
            'faqs' => [['question' => 'How high is Kilimanjaro?', 'answer' => '5,895 m.']],
        ]);
        MountainRoute::factory()->mapped()->for($mountain)->create(['name' => 'Machame Route', 'slug' => 'machame-route', 'distance_km' => 62]);
        MountainRoute::factory()->for($mountain)->create(['name' => 'Marangu Route', 'slug' => 'marangu-route']);
        MountainRoute::factory()->for($mountain)->create(['name' => 'Draft Route', 'is_published' => false]);

        $this->get('/en/mountains/kilimanjaro')
            ->assertOk()
            ->assertSee('Machame Route')
            ->assertSee('Marangu Route')
            ->assertDontSee('Draft Route')
            ->assertSee('Compare the Mount Kilimanjaro Routes')
            ->assertSee('data-mountain-map', false)
            ->assertSee('"@type":"Mountain"', false)
            ->assertSee('"@type":"FAQPage"', false);
    }

    public function test_the_route_map_lists_every_camp_once_with_its_height_in_metres_and_feet(): void
    {
        $mountain = Mountain::factory()->create(['name' => 'Mount Kilimanjaro', 'slug' => 'kilimanjaro']);
        MountainRoute::factory()->mapped()->for($mountain)->create(['name' => 'Machame Route', 'slug' => 'machame-route', 'sort_order' => 1]);
        MountainRoute::factory()->mapped()->for($mountain)->create([
            'name' => 'Umbwe Route',
            'slug' => 'umbwe-route',
            'sort_order' => 2,
            'waypoints' => [
                ['name' => 'Umbwe Gate', 'altitude' => 1640, 'lat' => -3.1898, 'lng' => 37.2796, 'kind' => 'gate'],
                ['name' => 'Uhuru Peak', 'altitude' => 5895, 'lat' => -3.0764, 'lng' => 37.354, 'kind' => 'summit'],
            ],
        ]);

        $html = $this->get('/en/mountains/kilimanjaro')
            ->assertOk()
            ->assertSee('Heights on Mount Kilimanjaro')
            ->assertSee('&quot;colour&quot;:&quot;#e8590c&quot;', false)
            ->getContent();

        // Highest first; the summit both routes share is listed once, with both routes; no height gets its feet twice.
        $table = preg_replace('/\s+/', ' ', strip_tags(substr($html, strpos($html, 'Heights on Mount Kilimanjaro'), strpos($html, '</table>', strpos($html, 'Heights on Mount Kilimanjaro')) - strpos($html, 'Heights on Mount Kilimanjaro'))));
        $this->assertMatchesRegularExpression('/Uhuru Peak Summit 5,895 m 19,341 ft Machame Route Umbwe Route Machame Camp Camp 2,835 m 9,301 ft Machame Route Machame Gate Gate 1,800 m 5,906 ft Machame Route Umbwe Gate Gate 1,640 m 5,381 ft Umbwe Route/', $table);
        $this->assertSame(1, substr_count($table, 'Uhuru Peak'));
        $this->assertStringNotContainsString('(', $table);

        $this->get('/fr/mountains/kilimanjaro')->assertOk()->assertSee("5\u{202F}895 m")->assertSee("19\u{202F}341 ft")->assertSee('Mètres')->assertSee('Pieds');
    }

    public function test_a_route_page_shows_the_map_profile_and_the_linked_package_itinerary(): void
    {
        $mountain = Mountain::factory()->create(['name' => 'Mount Kilimanjaro', 'slug' => 'kilimanjaro']);
        $tour = Tour::factory()->create([
            'name' => 'Kilimanjaro Machame Route – 7 Days',
            'type' => 'trekking',
            'price_from' => 6850,
            'price_to' => 7550,
            'itinerary' => [['day' => 1, 'title' => 'Machame Gate to Machame Camp', 'description' => '<p>Into the rainforest.</p>']],
        ]);
        MountainRoute::factory()->mapped()->for($mountain)->create(['name' => 'Machame Route', 'slug' => 'machame-route', 'tour_id' => $tour->id]);

        $this->get('/en/mountains/kilimanjaro/machame-route')
            ->assertOk()
            ->assertSee('Map of the Machame Route')
            ->assertSee('Altitude Profile')
            ->assertSee('Machame Gate to Machame Camp')
            ->assertSee('<p>Into the rainforest.</p>', false)
            ->assertSee('$6,850 to $7,550')
            ->assertSee(route('trekking.show', $tour->slug))
            ->assertSee('"@type":"TouristTrip"', false);
    }

    public function test_route_urls_are_scoped_to_their_mountain(): void
    {
        $kilimanjaro = Mountain::factory()->create(['slug' => 'kilimanjaro']);
        $meru = Mountain::factory()->create(['slug' => 'mount-meru']);
        MountainRoute::factory()->for($meru)->create(['slug' => 'momella-route']);

        $this->get('/en/mountains/mount-meru/momella-route')->assertOk();
        $this->get('/en/mountains/kilimanjaro/momella-route')->assertNotFound();
    }

    public function test_admins_can_edit_a_route(): void
    {
        $this->actingAs(User::factory()->create());
        $route = MountainRoute::factory()->create(['name' => 'Machame Route']);

        Livewire::test(EditMountainRoute::class, ['record' => $route->getRouteKey()])
            ->fillForm(['distance_km' => 62, 'difficulty' => 'challenging'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(62, $route->refresh()->distance_km);
    }

    public function test_the_menu_lists_mountains_and_their_routes(): void
    {
        $mountain = Mountain::factory()->create(['name' => 'Mount Kilimanjaro', 'slug' => 'kilimanjaro']);
        MountainRoute::factory()->for($mountain)->create(['name' => 'Lemosho Route', 'slug' => 'lemosho-route']);

        $this->get('/en')
            ->assertOk()
            ->assertSee(route('mountains.index'))
            ->assertSee(route('mountains.routes.show', ['kilimanjaro', 'lemosho-route']));
    }
}
