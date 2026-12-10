<?php

namespace Tests\Feature;

use App\Filament\Resources\Tours\Pages\EditTour;
use App\Models\SeoReport;
use App\Models\Setting;
use App\Models\Tour;
use App\Models\User;
use App\Support\Seo\SeoAuditor;
use App\Support\Seo\SeoTarget;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SeoAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_analyses_the_rendered_page_in_every_language(): void
    {
        $tour = $this->tour();

        $reports = app(SeoAuditor::class)->audit(SeoTarget::forModel($tour));

        $this->assertCount(4, $reports);
        $english = SeoReport::query()->where('page_key', "tour:{$tour->id}")->where('locale', 'en')->firstOrFail();

        $this->assertSame(200, $english->status_code);
        $this->assertSame(route('tours.show', ['locale' => 'en', 'tour' => $tour->slug]), $english->url);
        $this->assertSame('Serengeti Migration Safari', $english->label);
        $this->assertSame('Tour', $english->page_type);
        $this->assertSame('Serengeti migration safari', $english->focus_keyphrase);
        $this->assertStringStartsWith('Serengeti Migration Safari', $english->title);
        $this->assertNotNull($english->seo_score);
        $this->assertSame(SeoReport::GOOD, collect($english->checks['seo'])->firstWhere('id', 'keyphrase_title')['status']);
        $this->assertTrue($english->subject->is($tour));

        // No French keyphrase: the French page asks for one instead of using the English phrase.
        $french = SeoReport::query()->where('page_key', "tour:{$tour->id}")->where('locale', 'fr')->firstOrFail();
        $this->assertSame('keyphrase', $french->checks['seo'][0]['id']);
        $this->assertStringContainsString(',keyphrase,', $french->issues);
    }

    public function test_unpublished_pages_lose_their_reports(): void
    {
        $tour = $this->tour();
        app(SeoAuditor::class)->audit(SeoTarget::forModel($tour), ['en']);

        $tour->update(['is_published' => false]);
        app(SeoAuditor::class)->audit(SeoTarget::forModel($tour));

        $this->assertSame(0, SeoReport::query()->where('page_key', "tour:{$tour->id}")->count());
    }

    public function test_static_pages_are_analysed_with_their_settings_keyphrase(): void
    {
        Setting::set('plan_safari_seo_focus', 'plan a safari');

        $report = app(SeoAuditor::class)->audit(SeoTarget::forStatic('plan_safari'), ['en'])->first();

        $this->assertSame(200, $report->status_code);
        $this->assertSame('plan a safari', $report->focus_keyphrase);
        $this->assertSame('Plan Your Safari', $report->label);
        $this->assertNull($report->subject_type);
    }

    public function test_a_keyphrase_shared_by_two_pages_is_reported(): void
    {
        $first = $this->tour();
        $this->tour(['name' => 'Another Serengeti Trip']);

        $report = app(SeoAuditor::class)->audit(SeoTarget::forModel($first), ['en'])->first();

        $this->assertSame(SeoReport::BAD, collect($report->checks['seo'])->firstWhere('id', 'keyphrase_unique')['status']);
        $this->assertStringContainsString('Another Serengeti Trip', collect($report->checks['seo'])->firstWhere('id', 'keyphrase_unique')['text']);
    }

    public function test_the_command_analyses_every_page_and_forgets_removed_ones(): void
    {
        $tour = $this->tour();
        SeoReport::query()->create(['page_key' => 'tour:999999', 'locale' => 'en', 'url' => 'https://example.test/gone']);

        $this->artisan('seo:analyze')->assertSuccessful();

        $this->assertSame(4, SeoReport::query()->where('page_key', "tour:{$tour->id}")->count());
        $this->assertSame(4, SeoReport::query()->where('page_key', 'home')->count());
        $this->assertSame(0, SeoReport::query()->where('page_key', 'tour:999999')->count());
    }

    public function test_the_command_can_analyse_one_page(): void
    {
        $tour = $this->tour();

        $this->artisan('seo:analyze', ['page' => "tour:{$tour->id}", '--locale' => ['en']])
            ->expectsOutputToContain('Serengeti Migration Safari [en] SEO')
            ->assertSuccessful();

        $this->artisan('seo:analyze', ['page' => 'nonsense'])->assertFailed();
    }

    public function test_analysing_from_the_admin_keeps_the_admin_signed_in(): void
    {
        $user = User::factory()->create();
        $tour = $this->tour();
        $this->actingAs($user);

        Livewire::test(EditTour::class, ['record' => $tour->getRouteKey()])
            ->callAction(TestAction::make('analyseSeo')->schemaComponent('sections.seo-tab.seo', schema: 'form'))
            ->assertNotified();

        $this->assertTrue(auth('web')->check());
        $this->assertSame($user->id, auth('web')->id());
        $this->assertSame(1, SeoReport::query()->where('page_key', "tour:{$tour->id}")->where('locale', 'en')->count());
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function tour(array $attributes = []): Tour
    {
        return Tour::factory()->create($attributes + [
            'name' => 'Serengeti Migration Safari',
            'type' => 'safari',
            'is_published' => true,
            'overview' => '<p>A Serengeti migration safari follows the herds across the plains.</p>',
            'focus_keyphrase' => ['en' => 'Serengeti migration safari'],
        ]);
    }
}
