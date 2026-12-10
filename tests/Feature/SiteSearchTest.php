<?php

namespace Tests\Feature;

use App\Models\BikeRide;
use App\Models\BlogPost;
use App\Models\Destination;
use App\Models\Page;
use App\Models\Tour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_suggestions_start_at_three_letters_and_only_show_published_content(): void
    {
        Destination::factory()->create(['name' => 'Southern Serengeti', 'slug' => 'southern-serengeti']);
        Tour::factory()->create(['name' => 'Serengeti Migration Safari', 'slug' => 'serengeti-migration-safari']);
        Tour::factory()->create(['name' => 'Serengeti Draft', 'is_published' => false]);

        $this->getJson('/en/search/suggest?q=se')->assertOk()->assertJson(['results' => []]);

        $response = $this->getJson('/en/search/suggest?q=SEREN')->assertOk();

        $this->assertEqualsCanonicalizing(['Southern Serengeti', 'Serengeti Migration Safari'], collect($response->json('results'))->pluck('title')->all());
        $this->assertSame(url('/en/tours/serengeti-migration-safari'), collect($response->json('results'))->firstWhere('title', 'Serengeti Migration Safari')['url']);
        $response->assertJsonPath('all_url', url('/en/search?q=SEREN'));
    }

    public function test_titles_are_found_in_the_visitors_language_and_in_english(): void
    {
        Tour::factory()->create(['name' => ['en' => 'Kilimanjaro Machame Route', 'fr' => 'Kilimandjaro par la voie Machame'], 'type' => 'trekking', 'slug' => 'machame']);

        $this->getJson('/fr/search/suggest?q=kilimandjaro')->assertOk()
            ->assertJsonPath('results.0.title', 'Kilimandjaro par la voie Machame')
            ->assertJsonPath('results.0.url', url('/fr/trekking/machame'));

        $this->getJson('/fr/search/suggest?q=machame')->assertOk()->assertJsonCount(1, 'results');
    }

    public function test_main_pages_are_found_by_what_they_are_about(): void
    {
        $this->getJson('/en/search/suggest?q=sleeping bag')->assertOk()
            ->assertJsonPath('results.0.title', 'Kilimanjaro Packing List')
            ->assertJsonPath('results.0.url', url('/en/kilimanjaro-packing-list'));
    }

    public function test_the_results_page_groups_results_and_is_kept_out_of_search_engines(): void
    {
        Destination::factory()->create(['name' => 'Tarangire National Park', 'slug' => 'tarangire']);
        Tour::factory()->create(['name' => 'Tarangire Day Trip', 'slug' => 'tarangire-day-trip']);

        $this->get('/en/search?q=tarangire')
            ->assertOk()
            ->assertSee('noindex', false)
            ->assertSee('2 results for “tarangire”', false)
            ->assertSeeInOrder(['Destination', 'Tarangire National Park', 'Safari', 'Tarangire Day Trip']);

        $this->get('/en/search?q=zzzzz')->assertOk()->assertSee('Nothing found for');
    }

    public function test_words_inside_a_page_are_found_and_linked_to_where_they_are(): void
    {
        Page::query()->create(['is_published' => true, 'title' => 'Practical Guide', 'slug' => 'practical-guide', 'body' => '<h2>Luggage</h2><p>Soft duffel bags are best on the <strong>light aircraft</strong> flights.</p>']);

        $this->getJson('/en/search/suggest?q=duffel bags')->assertOk()
            ->assertJsonPath('results.0.title', 'Practical Guide')
            ->assertJsonPath('results.0.url', url('/en/practical-guide').'#:~:text=duffel%20bags%20are%20best%20on%20the')
            ->assertJsonPath('results.0.snippet.match', 'duffel bags');

        $this->get('/en/search?q=duffel bags')->assertOk()->assertSee('are best on the light aircraft flights.', false);
    }

    public function test_lists_inside_records_are_searched_but_not_keys_html_or_drafts(): void
    {
        Tour::factory()->create(['name' => 'Lemosho Climb', 'itinerary' => ['en' => [['day' => 1, 'title' => 'Gate', 'description' => '<p>Colobus monkeys in the rainforest.</p>']]]]);
        Tour::factory()->create(['name' => 'Hidden Draft', 'overview' => '<p>Colobus monkeys everywhere.</p>', 'is_published' => false]);
        Page::query()->create(['is_published' => true, 'title' => 'Styled Page', 'slug' => 'styled-page', 'body' => '<p class="wildebeest">Plain words.</p>']);

        $this->assertSame(['Lemosho Climb'], collect($this->getJson('/en/search/suggest?q=colobus')->json('results'))->pluck('title')->all());
        $this->getJson('/en/search/suggest?q=description')->assertOk()->assertJsonCount(0, 'results');
        $this->getJson('/en/search/suggest?q=wildebeest')->assertOk()->assertJsonCount(0, 'results');
    }

    public function test_a_title_match_ranks_above_a_match_in_the_text(): void
    {
        BlogPost::query()->create(['is_published' => true, 'slug' => 'a-day-out', 'title' => 'A Day Out', 'excerpt' => 'Walking with a Maasai guide.', 'published_at' => now()->subDay()]);
        Destination::factory()->create(['name' => 'Maasai Steppe', 'slug' => 'maasai-steppe']);

        $results = $this->getJson('/en/search/suggest?q=maasai')->assertOk()->json('results');

        $this->assertSame('Maasai Steppe', $results[0]['title']);
        $this->assertNull($results[0]['snippet']);
        $this->assertSame(url('/en/destinations/maasai-steppe'), $results[0]['url']);
        $this->assertContains('A Day Out', array_column($results, 'title'));
    }

    public function test_words_may_be_apart_and_accents_and_capitals_are_ignored(): void
    {
        Page::query()->create(['is_published' => true, 'title' => ['en' => 'Notes', 'fr' => 'Remarques'], 'slug' => 'notes', 'body' => ['en' => '<p>Nothing here.</p>', 'fr' => '<p>Une école de brousse près du parc.</p>']]);

        $this->getJson('/fr/search/suggest?q=ECOLE')->assertOk()
            ->assertJsonPath('results.0.title', 'Remarques')
            ->assertJsonPath('results.0.snippet.match', 'école');

        $this->getJson('/fr/search/suggest?q=parc brousse')->assertOk()->assertJsonPath('results.0.title', 'Remarques');
        $this->getJson('/en/search/suggest?q=ecole')->assertOk()->assertJsonCount(0, 'results');
    }

    public function test_words_written_in_a_page_view_and_ticked_ride_extras_are_found(): void
    {
        Page::query()->create(['is_published' => true, 'title' => 'About Us', 'slug' => 'about-us', 'body' => '<p>Short lead.</p>']);
        BikeRide::factory()->create(['name' => 'Coffee Lanes', 'slug' => 'coffee-lanes', 'ride' => ['included' => ['helmet']]]);

        $this->getJson('/en/search/suggest?q=refillable water')->assertOk()->assertJsonPath('results.0.title', 'About Us');
        $this->getJson('/en/search/suggest?q=helmet')->assertOk()->assertJsonPath('results.0.title', 'Coffee Lanes');
    }

    public function test_the_packing_list_text_is_searched_without_the_menu_around_it(): void
    {
        $this->getJson('/en/search/suggest?q=gaiters')->assertOk()
            ->assertJsonPath('results.0.title', 'Kilimanjaro Packing List');

        $this->getJson('/en/search/suggest?q=Popular searches')->assertOk()->assertJsonCount(0, 'results');
    }

    public function test_every_page_has_the_search_box(): void
    {
        $this->get('/en')
            ->assertOk()
            ->assertSee('data-site-search', false)
            ->assertSee('aria-label="Search the website"', false)
            ->assertSee(str_replace('/', '\/', url('/en/search/suggest')), false);
    }
}
