<?php

namespace Tests\Feature;

use App\Filament\Resources\Tours\Pages\EditTour;
use App\Models\Destination;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SafariMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_destination_page_maps_the_destination_among_the_others(): void
    {
        $crater = Destination::factory()->create(['name' => 'Ngorongoro Crater', 'latitude' => -3.175, 'longitude' => 35.5875, 'is_published' => true]);
        Destination::factory()->create(['name' => 'Lake Natron', 'latitude' => -2.4167, 'longitude' => 36.05, 'is_published' => true]);
        Destination::factory()->create(['name' => 'Hidden Place', 'latitude' => -3, 'longitude' => 35, 'is_published' => false]);
        $unmapped = Destination::factory()->create(['name' => 'Somewhere', 'is_published' => true]);

        $config = $this->mapConfig($this->get('/en/destinations/'.$crater->slug)->assertOk()->getContent());

        $this->assertSame('place', $config['mode']);
        $this->assertEqualsCanonicalizing(['Ngorongoro Crater', 'Lake Natron'], array_column($config['points'], 'name'));
        $this->assertSame(['Ngorongoro Crater'], array_column(array_filter($config['points'], fn (array $point) => $point['current']), 'name'));

        $this->get('/en/destinations/'.$unmapped->slug)->assertOk()->assertDontSee('data-safari-map', false);
    }

    public function test_tour_page_maps_the_route_in_visiting_order_from_arusha(): void
    {
        $arusha = Destination::factory()->create(['name' => 'Arusha', 'slug' => 'arusha', 'latitude' => -3.3869, 'longitude' => 36.683, 'is_published' => true]);
        $crater = Destination::factory()->create(['name' => 'Ngorongoro Crater', 'latitude' => -3.175, 'longitude' => 35.5875, 'is_published' => true]);
        $tarangire = Destination::factory()->create(['name' => 'Tarangire', 'latitude' => -3.8333, 'longitude' => 36.0, 'is_published' => true]);
        $unmapped = Destination::factory()->create(['name' => 'Somewhere', 'is_published' => true]);
        $tour = Tour::factory()->create(['type' => 'safari']);
        $tour->destinations()->sync([$crater->id => ['sort_order' => 1], $tarangire->id => ['sort_order' => 0, 'transport' => 'flight'], $unmapped->id => ['sort_order' => 2]]);

        $config = $this->mapConfig($this->get('/en/tours/'.$tour->slug)->assertOk()->getContent());

        // The route starts in Arusha, visits the stops in order and returns to Arusha.
        $this->assertSame('route', $config['mode']);
        $this->assertSame(['Arusha', 'Tarangire', 'Ngorongoro Crater', 'Arusha'], array_column($config['points'], 'name'));
        $this->assertTrue($config['points'][0]['start']);
        $this->assertSame(route('destinations.show', $arusha->slug), $config['points'][0]['url']);
        $this->assertSame(['flight', 'drive', 'drive'], array_column(array_slice($config['points'], 1), 'transport'));
        $this->assertTrue($config['points'][3]['end']);
    }

    public function test_zanzibar_holidays_do_not_return_to_arusha(): void
    {
        Destination::factory()->create(['name' => 'Arusha', 'slug' => 'arusha', 'latitude' => -3.3869, 'longitude' => 36.683, 'is_published' => true]);
        $zanzibar = Destination::factory()->create(['name' => 'Zanzibar', 'latitude' => -6.1659, 'longitude' => 39.2026, 'is_published' => true]);
        $tour = Tour::factory()->create(['type' => 'zanzibar']);
        $tour->destinations()->sync([$zanzibar->id => ['sort_order' => 0, 'transport' => 'flight']]);

        $this->assertSame(['Arusha', 'Zanzibar'], array_column($tour->routePoints(), 'name'));
    }

    public function test_admin_saves_the_route_in_the_order_the_destinations_are_listed(): void
    {
        $this->actingAs(User::factory()->create());
        $crater = Destination::factory()->create(['name' => 'Ngorongoro Crater']);
        $tarangire = Destination::factory()->create(['name' => 'Tarangire']);
        $tour = Tour::factory()->create();
        $tour->destinations()->sync([$crater->id, $tarangire->id]);

        Livewire::test(EditTour::class, ['record' => $tour->getRouteKey()])
            ->fillForm(['destinations' => [(string) $tarangire->id, (string) $crater->id], 'flight_destinations' => [(string) $crater->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(['Tarangire', 'Ngorongoro Crater'], $tour->refresh()->destinations->pluck('name')->all());
        $this->assertSame(['drive', 'flight'], $tour->destinations->pluck('pivot.transport')->all());
    }

    public function test_coordinate_correction_moves_default_points_and_keeps_edited_ones(): void
    {
        $tarangire = Destination::factory()->create(['slug' => 'tarangire-national-park', 'latitude' => -3.8333, 'longitude' => 36.0]);
        $edited = Destination::factory()->create(['slug' => 'lake-eyasi', 'latitude' => -3.7, 'longitude' => 35.2]);

        (require database_path('migrations/2026_10_05_121017_correct_destination_map_coordinates.php'))->up();

        $this->assertSame([-4.1248, 36.0857], [$tarangire->refresh()->latitude, $tarangire->longitude]);
        $this->assertSame([-3.7, 35.2], [$edited->refresh()->latitude, $edited->longitude]);
    }

    /**
     * @return array{mode: string, points: array<int, array<string, mixed>>}
     */
    protected function mapConfig(string $html): array
    {
        $this->assertSame(1, preg_match('/data-safari-map="([^"]+)"/', $html, $match), 'No map on the page.');

        return json_decode(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5), true);
    }
}
