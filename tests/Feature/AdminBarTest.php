<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageToursPages;
use App\Filament\Pages\SeoPages;
use App\Filament\Resources\Destinations\DestinationResource;
use App\Filament\Resources\MountainRoutes\MountainRouteResource;
use App\Filament\Resources\Tours\TourResource;
use App\Http\Middleware\RememberAdminSignIn;
use App\Models\Destination;
use App\Models\Mountain;
use App\Models\MountainRoute;
use App\Models\SeoReport;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AdminBarTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_never_contain_the_admin_bar_so_the_page_cache_cannot_leak_it(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSeeText('Log Out');

        $this->actingAs(User::factory()->create());

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSeeText('Log Out')
            ->assertDontSee(route('filament.admin.auth.logout'), false);
    }

    public function test_pages_carry_only_the_route_and_record_ids_for_the_toolbar(): void
    {
        $tour = Tour::factory()->create(['type' => 'safari', 'is_published' => true]);

        $context = $this->contextOf($this->get(route('tours.show', $tour->slug)));

        $this->assertSame(['route' => 'tours.show', 'locale' => 'en', 'params' => ['tour' => $tour->id]], $context);
    }

    public function test_guests_get_no_toolbar(): void
    {
        $this->getJson('/admin-bar?context='.urlencode(json_encode(['route' => 'home'])))
            ->assertNoContent();
    }

    public function test_the_toolbar_is_never_cached(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->get('/admin-bar?context='.urlencode(json_encode(['route' => 'home'])));

        $response->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame('no-cache', $response->headers->get('X-LiteSpeed-Cache-Control'));
    }

    public function test_signed_in_admins_get_a_toolbar_with_dashboard_and_log_out(): void
    {
        $this->actingAs(User::factory()->create());

        $this->toolbar(['route' => 'home'])
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Edit Homepage')
            ->assertSee(route('filament.admin.auth.logout'), false);
    }

    public function test_it_links_to_edit_the_tour_being_viewed(): void
    {
        $this->actingAs(User::factory()->create());
        $tour = Tour::factory()->create(['type' => 'safari', 'is_published' => true]);

        $this->toolbar($this->contextOf($this->get(route('tours.show', $tour->slug))))
            ->assertSee('Edit Tour')
            ->assertSee(TourResource::getUrl('edit', ['record' => $tour]), false);
    }

    public function test_it_links_to_edit_the_destination_being_viewed(): void
    {
        $this->actingAs(User::factory()->create());
        $destination = Destination::factory()->create(['is_published' => true]);

        $this->toolbar($this->contextOf($this->get(route('destinations.show', $destination->slug))))
            ->assertSee('Edit Destination')
            ->assertSee(DestinationResource::getUrl('edit', ['record' => $destination]), false);
    }

    public function test_it_links_to_edit_the_mountain_route_being_viewed(): void
    {
        $this->actingAs(User::factory()->create());
        $mountain = Mountain::factory()->create(['is_published' => true]);
        $route = MountainRoute::factory()->for($mountain)->create(['is_published' => true]);

        $this->toolbar($this->contextOf($this->get(route('mountains.routes.show', [$mountain->slug, $route->slug]))))
            ->assertSee('Edit Route')
            ->assertSee(MountainRouteResource::getUrl('edit', ['record' => $route]), false);
    }

    public function test_listing_pages_link_to_their_page_editor_and_their_records(): void
    {
        $this->actingAs(User::factory()->create());

        $this->toolbar($this->contextOf($this->get(route('tours.index'))))
            ->assertSee('Edit Page')
            ->assertSee(ManageToursPages::getUrl(), false)
            ->assertSee('Manage Tours')
            ->assertSee(TourResource::getUrl(), false);
    }

    public function test_plan_your_safari_links_to_its_seo(): void
    {
        $this->actingAs(User::factory()->create());

        $this->toolbar($this->contextOf($this->get(route('plan-safari'))))
            ->assertSee('Edit Page SEO')
            ->assertSee(SeoPages::getUrl(['key' => 'plan_safari']), false)
            ->assertDontSee('Edit Tour');
    }

    public function test_a_tampered_context_only_loses_links(): void
    {
        $this->actingAs(User::factory()->create());

        $this->toolbar(['route' => 'tours.show', 'params' => ['tour' => 999999, 'user' => 1]])
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertDontSee('Edit Tour');
    }

    public function test_it_shows_the_page_seo_scores(): void
    {
        $this->actingAs(User::factory()->create());
        $tour = Tour::factory()->create(['type' => 'safari', 'is_published' => true]);
        SeoReport::query()->create([
            'page_key' => "tour:{$tour->id}", 'locale' => 'en', 'url' => 'https://example.test', 'status_code' => 200,
            'seo_score' => 82, 'readability_score' => 64, 'analyzed_at' => now(),
        ]);

        $this->toolbar(['route' => 'tours.show', 'locale' => 'en', 'params' => ['tour' => $tour->id]])
            ->assertSeeInOrder(['SEO', '82', 'Readability', '64']);
    }

    public function test_opening_the_admin_leaves_the_toolbar_hint_cookie(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin')->assertOk()->assertCookie(RememberAdminSignIn::COOKIE, '1', encrypted: false);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    protected function toolbar(array $context): TestResponse
    {
        return $this->get('/admin-bar?context='.urlencode(json_encode($context)));
    }

    /**
     * @return array<string, mixed>
     */
    protected function contextOf(TestResponse $page): array
    {
        $page->assertOk();
        preg_match('#<script type="application/json" id="admin-bar-context">(.*?)</script>#s', $page->getContent(), $match);

        return json_decode($match[1], true);
    }
}
