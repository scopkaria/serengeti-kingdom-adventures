<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\Redirect;
use App\Models\Tour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizedRoutingTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_and_old_unprefixed_addresses_redirect_permanently_to_english(): void
    {
        $this->get('/')->assertStatus(301)->assertRedirect('/en');
        $this->get('/destinations?page=2')->assertStatus(301)->assertRedirect('/en/destinations?page=2');
    }

    public function test_every_language_prefix_serves_the_page_and_links_stay_in_that_language(): void
    {
        $destination = Destination::factory()->create(['slug' => 'lake-natron']);

        foreach (['en', 'fr', 'de', 'es'] as $locale) {
            $this->get("/{$locale}/destinations/lake-natron")
                ->assertOk()
                ->assertSee('<html lang="'.$locale.'"', false)
                ->assertSee('href="'.url("/{$locale}/destinations").'"', false);
        }
    }

    public function test_legacy_redirects_land_on_the_english_address_in_one_hop(): void
    {
        Redirect::create(['from_path' => '/old-safari-page/', 'to_path' => url('/tours'), 'status_code' => 301]);

        $this->get('/old-safari-page')->assertStatus(301)->assertRedirect(url('/en/tours'));
    }

    public function test_pages_link_their_translations_for_search_engines_and_visitors(): void
    {
        Destination::factory()->create(['slug' => 'lake-natron']);

        $this->get('/fr/destinations/lake-natron')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/fr/destinations/lake-natron').'">', false)
            ->assertSee('<link rel="alternate" hreflang="de" href="'.url('/de/destinations/lake-natron').'">', false)
            ->assertSee('<link rel="alternate" hreflang="x-default" href="'.url('/en/destinations/lake-natron').'">', false)
            ->assertSee('<meta property="og:locale" content="fr_FR">', false)
            ->assertSee('href="'.url('/es/destinations/lake-natron').'" hreflang="es"', false);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<loc>'.url('/de/destinations/lake-natron').'</loc>', false)
            ->assertSee('<xhtml:link rel="alternate" hreflang="es" href="'.url('/es/destinations/lake-natron').'" />', false);
    }

    public function test_unknown_language_prefixes_are_not_served(): void
    {
        $this->get('/it/destinations')->assertRedirect('/en/it/destinations');
        $this->get('/en/it/destinations')->assertNotFound();
    }

    public function test_menu_lists_destinations_alphabetically_in_the_visitors_language(): void
    {
        foreach ([['Zanzibar', 'Zanzibar'], ['Lake Natron', 'Lac Natron'], ['Ngorongoro Crater', 'Cratère du Ngorongoro']] as [$english, $french]) {
            Destination::factory()->create(['name' => ['en' => $english, 'fr' => $french], 'is_published' => true, 'is_featured' => false]);
        }

        $this->get('/en')->assertSeeInOrder(['Lake Natron', 'Ngorongoro Crater', 'Zanzibar']);
        $this->get('/fr')->assertSeeInOrder(['Cratère du Ngorongoro', 'Lac Natron', 'Zanzibar']);
    }

    public function test_safaris_menu_lists_each_safari_and_trek_under_its_heading(): void
    {
        $safari = Tour::factory()->create(['name' => ['en' => 'Crater Safari', 'fr' => 'Safari du cratère'], 'type' => 'safari', 'duration_days' => 7]);
        $trek = Tour::factory()->create(['name' => 'Machame Route', 'type' => 'trekking', 'duration_days' => 10]);
        Tour::factory()->create(['name' => 'Hidden Safari', 'type' => 'safari', 'is_published' => false]);

        $this->get('/en')
            ->assertSeeInOrder(['Safari Tours', 'Crater Safari', 'Kilimanjaro Climbs', 'Machame Route'])
            ->assertSee('/en/tours/'.$safari->slug)
            ->assertSee('/en/trekking/'.$trek->slug)
            ->assertDontSee('Hidden Safari');
        $this->get('/fr')->assertSee('Safari du cratère')->assertSee('/fr/tours/'.$safari->slug);
    }

    public function test_livewire_script_and_assets_are_not_redirected_to_a_language(): void
    {
        preg_match('/src="([^"]*livewire[^"]*\.js[^"]*)"/', $this->get('/en')->getContent(), $script);

        $this->assertNotEmpty($script, 'The page does not load the Livewire script.');
        $this->get(parse_url(html_entity_decode($script[1]), PHP_URL_PATH))->assertOk();
        $this->get('/livewire-0a1b2c3d/livewire.min.js')->assertNotFound();
    }
}
