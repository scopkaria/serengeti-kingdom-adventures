<?php

namespace Tests\Feature;

use App\Filament\Resources\Destinations\Pages\EditDestination;
use App\Models\Destination;
use App\Models\Setting;
use App\Models\Tour;
use App\Models\User;
use App\Support\Translation\ClaudeTranslator;
use App\Support\Translation\ContentTranslator;
use App\Support\Translation\TranslationFailed;
use App\Support\Translation\Translator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContentTranslationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @var array<int, array<string, string>>
     */
    protected array $requests = [];

    protected function setUp(): void
    {
        parent::setUp();

        // A stand-in for the Claude API: prefixes each string with the target language.
        $this->app->bind(Translator::class, fn () => new class($this) implements Translator
        {
            public function __construct(protected ContentTranslationTest $test) {}

            public function translate(array $strings, string $targetLocale): array
            {
                $this->test->record($strings);

                return array_map(fn (string $text) => "[{$targetLocale}] {$text}", $strings);
            }
        });
    }

    /**
     * @param  array<string, string>  $strings
     */
    public function record(array $strings): void
    {
        $this->requests[] = $strings;
    }

    public function test_a_tour_is_translated_with_its_structure_intact(): void
    {
        $tour = Tour::factory()->create([
            'name' => 'Serengeti Safari',
            'overview' => '<p>Follow the <strong>Great Migration</strong>.</p>',
            'itinerary' => [
                ['day' => 1, 'title' => 'Arrive in Arusha', 'altitude' => '1,400 m', 'description' => '<p>Welcome.</p>'],
                ['day' => 2, 'title' => 'Tarangire', 'description' => '<p>Elephants.</p>'],
            ],
            'inclusions' => ['Park fees', 'Private guide'],
        ]);

        $count = app(ContentTranslator::class)->translateModel($tour, 'fr');

        $tour->refresh();
        $itinerary = $tour->getTranslation('itinerary', 'fr');

        $this->assertSame(4, $count);
        $this->assertSame('[fr] Serengeti Safari', $tour->getTranslation('name', 'fr'));
        $this->assertSame('[fr] <p>Follow the <strong>Great Migration</strong>.</p>', $tour->getTranslation('overview', 'fr'));
        $this->assertSame(1, $itinerary[0]['day']);
        $this->assertSame('1,400 m', $itinerary[0]['altitude']);
        $this->assertSame('[fr] Arrive in Arusha', $itinerary[0]['title']);
        $this->assertSame('[fr] <p>Elephants.</p>', $itinerary[1]['description']);
        $this->assertSame(['[fr] Park fees', '[fr] Private guide'], $tour->getTranslation('inclusions', 'fr'));
        $this->assertSame('Serengeti Safari', $tour->getTranslation('name', 'en'));
    }

    public function test_existing_translations_are_kept_unless_forced(): void
    {
        $destination = Destination::factory()->create(['name' => 'Lake Natron', 'tagline' => 'A red soda lake.']);
        $destination->setTranslation('name', 'de', 'Natronsee')->save();

        app(ContentTranslator::class)->translateModel($destination, 'de');
        $destination->refresh();

        $this->assertSame('Natronsee', $destination->getTranslation('name', 'de'));
        $this->assertSame('[de] A red soda lake.', $destination->getTranslation('tagline', 'de'));

        app(ContentTranslator::class)->translateModel($destination, 'de', force: true);

        $this->assertSame('[de] Lake Natron', $destination->refresh()->getTranslation('name', 'de'));
    }

    public function test_long_html_is_split_into_requests_and_rejoined_in_order(): void
    {
        $paragraphs = collect(range(1, 60))->map(fn (int $n) => '<p>'.str_repeat("Paragraph {$n}. ", 25).'</p>');
        $body = $paragraphs->implode('');

        $translated = app(ContentTranslator::class)->translateStructure(['body' => $body], 'es')['body'];

        $this->assertGreaterThan(1, count($this->requests));
        $this->assertSame($body, str_replace('[es] ', '', $translated));
        $this->assertStringStartsWith('[es] <p>Paragraph 1.', $translated);
    }

    public function test_the_command_translates_content_and_site_text_into_every_language(): void
    {
        $destination = Destination::factory()->create(['name' => 'Lake Natron']);
        $hidden = Destination::factory()->create(['name' => 'Old Destination', 'is_published' => false]);
        Setting::set('home_hero_heading', 'Extraordinary Tanzania');

        $this->artisan('content:translate', ['--only' => ['destinations', 'settings']])->assertSuccessful();

        $this->assertSame('[fr] Lake Natron', $destination->refresh()->getTranslation('name', 'fr'));
        $this->assertSame('[es] Lake Natron', $destination->getTranslation('name', 'es'));
        $this->assertSame('', (string) $hidden->refresh()->getTranslation('name', 'fr', false));
        $this->assertSame('[de] Extraordinary Tanzania', Setting::translated('home_hero_heading', locale: 'de'));
        $this->assertSame('Extraordinary Tanzania', Setting::translated('home_hero_heading', locale: 'en'));
    }

    public function test_the_admin_button_translates_one_language(): void
    {
        $this->actingAs(User::factory()->create());
        $destination = Destination::factory()->create(['name' => 'Lake Natron']);

        Livewire::test(EditDestination::class, ['record' => $destination->getRouteKey()])
            ->callAction('autoTranslate', ['locale' => 'fr']);

        $this->assertSame('[fr] Lake Natron', $destination->refresh()->getTranslation('name', 'fr'));
        $this->assertSame('', (string) $destination->getTranslation('name', 'de', false));
    }

    public function test_a_missing_api_key_is_reported_clearly(): void
    {
        $this->expectException(TranslationFailed::class);
        $this->expectExceptionMessage('ANTHROPIC_API_KEY');

        (new ClaudeTranslator(null, 'claude-opus-5-5', 'low'))->translate(['s0' => 'Hello'], 'fr');
    }
}
