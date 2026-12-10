<?php

namespace Tests\Feature;

use App\Filament\Pages\SeoDashboard;
use App\Filament\Pages\SeoPages;
use App\Filament\Pages\SeoSettings;
use App\Filament\Resources\Tours\Pages\EditTour;
use App\Filament\Resources\Tours\Pages\ListTours;
use App\Http\Middleware\PurgePageCache;
use App\Models\Inquiry;
use App\Models\SeoReport;
use App\Models\Setting;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Livewire\Livewire;
use Tests\TestCase;

class SeoAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_the_seo_screens_render(): void
    {
        $this->report(Tour::factory()->create(['name' => 'Ngorongoro Crater Day Trip']), 35);

        $this->get(SeoDashboard::getUrl())
            ->assertOk()
            ->assertSee('Average SEO score')
            ->assertSee('What to fix')
            ->assertSee('Ngorongoro Crater Day Trip');

        $this->get(SeoPages::getUrl(['key' => 'blog']))->assertOk()->assertSee('Focus keyphrase')->assertSee('Google preview');
        $this->get(SeoSettings::getUrl())->assertOk()->assertSee('Google Analytics 4 ID')->assertSee('Cookie consent banner');
    }

    public function test_the_dashboard_filters_by_problem_and_language(): void
    {
        $withoutKeyphrase = $this->report(Tour::factory()->create(['name' => 'Tarangire Safari']), 50, ',keyphrase,og_image,');
        $fine = $this->report(Tour::factory()->create(['name' => 'Zanzibar Escape']), 90, ',');

        Livewire::test(SeoDashboard::class)
            ->filterTable('issue', 'keyphrase')
            ->assertCanSeeTableRecords([$withoutKeyphrase])
            ->assertCanNotSeeTableRecords([$fine]);
    }

    public function test_the_tours_list_shows_seo_and_readability_scores(): void
    {
        $tour = Tour::factory()->create();
        $this->report($tour, 83, ',', readability: 61);

        Livewire::test(ListTours::class)
            ->assertTableColumnStateSet('seo_score', 83, $tour)
            ->assertTableColumnStateSet('readability_score', 61, $tour);
    }

    public function test_the_tour_form_saves_the_focus_keyphrase_and_shows_the_analysis(): void
    {
        $tour = Tour::factory()->create(['name' => 'Kilimanjaro Machame Route']);
        $this->report($tour, 77, ',');

        Livewire::test(EditTour::class, ['record' => $tour->getRouteKey()])
            ->assertSee('SEO 77/100')
            ->assertSee('Google preview')
            ->fillForm(['focus_keyphrase' => 'Machame route'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Machame route', $tour->fresh()->getTranslation('focus_keyphrase', 'en'));
    }

    public function test_main_pages_seo_is_saved_per_language(): void
    {
        Livewire::test(SeoPages::class, ['key' => 'mountains'])
            ->fillForm(['title' => 'Climb Tanzania’s Mountains', 'description' => 'Every route on Kilimanjaro, Meru, Lengai and Hanang.', 'focus' => 'Tanzania mountains', 'noindex' => false])
            ->call('save')
            ->assertHasNoFormErrors()
            ->call('switchLocale', 'fr')
            ->fillForm(['title' => 'Gravir les montagnes de Tanzanie', 'focus' => 'montagnes de Tanzanie'])
            ->call('save');

        $this->assertSame('Climb Tanzania’s Mountains', Setting::get('mountains_seo_title'));
        $this->assertSame('Tanzania mountains', Setting::get('mountains_seo_focus'));
        $this->assertSame('Gravir les montagnes de Tanzanie', Setting::get('mountains_seo_title@fr'));
        $this->assertSame('montagnes de Tanzanie', Setting::get('mountains_seo_focus@fr'));

        $this->get(route('mountains.index'))->assertSee('<title>Climb Tanzania’s Mountains', false);
        $this->get(route('mountains.index', ['locale' => 'fr']))->assertSee('<title>Gravir les montagnes de Tanzanie', false);
    }

    public function test_tracking_and_consent_settings_are_saved(): void
    {
        Livewire::test(SeoSettings::class)
            ->fillForm([
                'google_site_verification' => 'abc123',
                'ga4_measurement_id' => 'G-ABC123XYZ',
                'gtm_container_id' => '',
                'meta_pixel_id' => '',
                'consent_enabled' => true,
                'consent_message_en' => 'We use cookies.',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('abc123', Setting::get('google_site_verification'));
        $this->assertSame('G-ABC123XYZ', Setting::get('ga4_measurement_id'));
        $this->assertSame('We use cookies.', Setting::get('consent_message'));

        Livewire::test(SeoSettings::class)
            ->fillForm(['ga4_measurement_id' => 'not-an-id'])
            ->call('save')
            ->assertHasFormErrors(['ga4_measurement_id']);
    }

    public function test_content_changes_purge_the_page_cache(): void
    {
        $middleware = new PurgePageCache;

        $saved = $middleware->handle(Request::create('/'), function () {
            Tour::factory()->create();

            return response('ok');
        });

        $untouched = $middleware->handle(Request::create('/'), function () {
            Inquiry::query()->create(['full_name' => 'Ann', 'email' => 'ann@example.com', 'message' => 'Hi']);

            return response('ok');
        });

        $this->assertSame('*', $saved->headers->get('X-LiteSpeed-Purge'));
        $this->assertNull($untouched->headers->get('X-LiteSpeed-Purge'));
    }

    protected function report(Tour $tour, int $score, string $issues = ',', ?int $readability = 60): SeoReport
    {
        return SeoReport::query()->create([
            'page_key' => "tour:{$tour->id}",
            'locale' => 'en',
            'subject_type' => $tour->getMorphClass(),
            'subject_id' => $tour->id,
            'label' => $tour->name,
            'page_type' => 'Tour',
            'url' => 'https://example.test/en/tours/'.$tour->slug,
            'status_code' => 200,
            'seo_score' => $score,
            'readability_score' => $readability,
            'issues' => $issues,
            'checks' => ['seo' => [], 'readability' => []],
            'analyzed_at' => now(),
        ]);
    }
}
