<?php

namespace Tests\Feature;

use App\Models\SeoReport;
use App\Support\Seo\ContentAnalyzer;
use App\Support\Seo\Language;
use App\Support\Seo\PageSnapshot;
use App\Support\Seo\Text;
use Tests\TestCase;

class SeoAnalyzerTest extends TestCase
{
    public function test_it_reads_the_head_tags_and_only_the_main_content(): void
    {
        $page = $this->page(
            title: 'Serengeti Safari Guide | Serengeti Kingdom Adventures',
            description: 'Plan a Serengeti safari.',
            main: '<h1>Serengeti</h1><nav><a href="/en/tours">Menu link</a></nav><p>Real text.</p><form><p>Form text</p></form><section data-seo-ignore><p>Banner text</p></section>',
        );

        $this->assertSame('Serengeti Safari Guide | Serengeti Kingdom Adventures', $page->title);
        $this->assertSame('Plan a Serengeti safari.', $page->metaDescription);
        $this->assertSame('https://example.test/en/serengeti-safari', $page->canonical);
        $this->assertSame(['Serengeti'], $page->h1);
        $this->assertSame(['Real text.'], $page->paragraphs());
        $this->assertSame([], $page->links);
    }

    public function test_readability_reads_written_sentences_not_labels_and_lists(): void
    {
        $page = $this->page(main: '<h1>Tour</h1><p>Duration</p><p>5 Days</p><ul><li>Arusha</li><li>Tarangire</li></ul><p>We drive to Tarangire in the morning. The elephants gather at the river.</p>');

        $this->assertSame(['We drive to Tarangire in the morning. The elephants gather at the river.'], $page->proseBlocks());
    }

    public function test_the_introduction_is_the_first_paragraph_after_the_page_header(): void
    {
        $page = $this->page(main: '<header><h1>Tarangire National Park</h1><p>Giant baobabs and elephant herds in northern Tanzania.</p></header><p>Tarangire National Park lies two hours from Arusha, along the Tarangire River.</p>');

        $this->assertSame('Tarangire National Park lies two hours from Arusha, along the Tarangire River.', $page->introduction());
    }

    public function test_a_subheading_reflects_the_topic_with_more_than_half_of_the_keyphrase(): void
    {
        $page = $this->page(main: '<h1>Safari</h1><p>Text.</p><h2>Ngorongoro Crater Safari</h2><p>Text.</p><h2>Getting There</h2><p>Text.</p><h2>Tarangire Lodges</h2><p>Text.</p>');

        $this->assertSame(SeoReport::GOOD, $this->seoCheck('keyphrase_subheadings', $page, 'Ngorongoro and Tarangire safari'));
    }

    public function test_keyphrase_occurrences_are_counted_per_sentence_in_any_word_order(): void
    {
        $page = $this->page(main: '<h1>Ngorongoro & Tarangire Safari</h1><p>Tarangire comes first on this safari, then the Ngorongoro Crater. Every day is private.</p>');
        $density = collect((new ContentAnalyzer)->seoChecks($page, 'Ngorongoro and Tarangire safari', 'en'))->firstWhere('id', 'keyphrase_density');

        $this->assertStringContainsString('found 2 times', $density['text']);
    }

    public function test_text_of_neighbouring_elements_does_not_run_together(): void
    {
        $page = $this->page(main: '<ul><li><span>Tree-climbing lions</span><span>Lions that rest in acacia trees.</span></li></ul>');

        $this->assertSame('Tree-climbing lions Lions that rest in acacia trees.', $page->blocks[0]['text']);
    }

    public function test_decorative_images_are_not_counted_as_missing_alt_text(): void
    {
        $page = $this->page(main: '<p>Text.</p><img src="a.jpg" alt="Lions at dawn"><img src="logo.png" alt=""><img src="bg.jpg" aria-hidden="true"><img src="b.jpg">');

        $this->assertSame([['src' => 'a.jpg', 'alt' => 'Lions at dawn'], ['src' => 'b.jpg', 'alt' => null]], $page->images);
    }

    public function test_cards_count_as_links_but_not_as_this_pages_text(): void
    {
        $page = $this->page(main: '<p>Our own words.</p><a data-seo-card href="/en/tours/other"><img src="x.jpg" alt="Other tour"><h3>Other tour</h3><p>Card text</p></a>');

        $this->assertSame(['Our own words.'], $page->paragraphs());
        $this->assertSame([], $page->images);
        $this->assertCount(1, $page->links);
        $this->assertTrue($page->links[0]['internal']);
    }

    public function test_keyphrase_in_the_title_is_best_at_the_start(): void
    {
        $this->assertSame(SeoReport::GOOD, $this->seoCheck('keyphrase_title', $this->page(title: 'Serengeti Safari: Planning Guide'), 'Serengeti safari'));
        $this->assertSame(SeoReport::OK, $this->seoCheck('keyphrase_title', $this->page(title: 'Planning Your Serengeti Safari'), 'Serengeti safari'));
        $this->assertSame(SeoReport::BAD, $this->seoCheck('keyphrase_title', $this->page(title: 'Planning Guide'), 'Serengeti safari'));
    }

    public function test_keyphrase_matching_allows_plurals_and_accents(): void
    {
        $this->assertSame(2, Text::countPhrase('Serengeti safaris are special. A Serengeti safari is…', 'serengeti safari'));
        $this->assertSame(1, Text::countPhrase('Le Kilimandjaro et le Mont Méru', 'mont meru'));
        $this->assertTrue(Text::mentions('The best time to visit the Serengeti on safari', 'Serengeti safari', Language::for('en')));
    }

    public function test_keyphrase_density_flags_too_few_and_stuffing(): void
    {
        $filler = str_repeat('Lions rest in the shade of acacia trees while guides explain the ecosystem. ', 25);

        $none = $this->page(main: "<p>{$filler}</p>");
        $right = $this->page(main: '<p>A Serengeti safari is the classic trip. '.$filler.' Book your Serengeti safari early.</p>');
        $stuffed = $this->page(main: '<p>'.str_repeat('Serengeti safari. ', 30).$filler.'</p>');

        $this->assertSame(SeoReport::BAD, $this->seoCheck('keyphrase_density', $none, 'Serengeti safari'));
        $this->assertSame(SeoReport::GOOD, $this->seoCheck('keyphrase_density', $right, 'Serengeti safari'));
        $this->assertSame(SeoReport::BAD, $this->seoCheck('keyphrase_density', $stuffed, 'Serengeti safari'));
    }

    public function test_meta_description_length(): void
    {
        $this->assertSame(SeoReport::BAD, $this->seoCheck('meta_length', $this->page(description: null)));
        $this->assertSame(SeoReport::OK, $this->seoCheck('meta_length', $this->page(description: 'Too short.')));
        $this->assertSame(SeoReport::GOOD, $this->seoCheck('meta_length', $this->page(description: str_repeat('a', 140))));
    }

    public function test_title_width_is_measured_in_pixels_like_google(): void
    {
        $this->assertEqualsWithDelta(85.6, Text::titleWidth('Serengeti'), 0.1);
        $this->assertSame(SeoReport::GOOD, $this->seoCheck('title_width', $this->page(title: 'Serengeti Safari Guide | Serengeti Kingdom Adventures')));
        $this->assertSame(SeoReport::BAD, $this->seoCheck('title_width', $this->page(title: str_repeat('Serengeti Safari Guide ', 5))));
    }

    public function test_links_images_canonical_and_noindex(): void
    {
        $page = $this->page(main: '<h1>Title</h1><p>See <a href="/en/destinations/serengeti">Serengeti</a> and <a href="https://www.tanzaniaparks.go.tz">TANAPA</a>.</p><img src="a.jpg" alt="Lions"><img src="b.jpg">', robots: 'noindex, follow');

        $this->assertSame(SeoReport::GOOD, $this->seoCheck('internal_links', $page));
        $this->assertSame(SeoReport::GOOD, $this->seoCheck('outbound_links', $page));
        $this->assertSame(SeoReport::OK, $this->seoCheck('image_alt', $page));
        $this->assertSame(SeoReport::GOOD, $this->seoCheck('canonical', $page));
        $this->assertSame(SeoReport::BAD, $this->seoCheck('indexable', $page));
        $this->assertSame(SeoReport::GOOD, $this->seoCheck('h1', $page));
    }

    public function test_a_keyphrase_used_on_another_page_is_flagged(): void
    {
        $checks = (new ContentAnalyzer)->seoChecks($this->page(), 'Serengeti safari', 'en', otherPagesWithKeyphrase: ['Serengeti National Park']);

        $this->assertSame(SeoReport::BAD, collect($checks)->firstWhere('id', 'keyphrase_unique')['status']);
    }

    public function test_a_page_without_a_keyphrase_never_outscores_an_optimised_one(): void
    {
        $analyzer = new ContentAnalyzer;
        $text = str_repeat('Our guides know the Serengeti safari routes well, and they plan every game drive with care. ', 20);
        $page = $this->page(
            title: 'Serengeti Safari Guide | Serengeti Kingdom Adventures',
            description: 'Plan your Serengeti safari with local guides: the best seasons, parks, lodges and the Great Migration, explained by our Tanzania team.',
            main: '<h1>Serengeti Safari</h1><p>A Serengeti safari starts here. '.$text.'</p><h2>Serengeti safari seasons</h2><p>'.$text.'</p><img src="a.jpg" alt="Serengeti safari lions"><a href="/en/tours">Tours</a><a href="https://www.tanzaniaparks.go.tz">TANAPA</a>',
            url: 'https://example.test/en/serengeti-safari',
        );

        $without = ContentAnalyzer::score($analyzer->seoChecks($page, null, 'en'));
        $with = ContentAnalyzer::score($analyzer->seoChecks($page, 'Serengeti safari', 'en'));

        $this->assertGreaterThan(70, $with);
        $this->assertLessThanOrEqual(70, $without);
        $this->assertGreaterThan($without, $with);
    }

    public function test_scores_follow_the_yoast_formula(): void
    {
        $this->assertSame(100, ContentAnalyzer::score([['status' => 'good'], ['status' => 'good']]));
        $this->assertSame(67, ContentAnalyzer::score([['status' => 'good'], ['status' => 'bad']]));
        $this->assertSame(33, ContentAnalyzer::score([['status' => 'bad']]));
        $this->assertNull(ContentAnalyzer::score([]));
        $this->assertSame(SeoReport::GOOD, SeoReport::band(71));
        $this->assertSame(SeoReport::OK, SeoReport::band(70));
        $this->assertSame(SeoReport::BAD, SeoReport::band(40));
    }

    public function test_syllables_are_counted_per_language(): void
    {
        $english = Language::for('en');
        $this->assertSame(5, $english->syllables('Kilimanjaro'));
        $this->assertSame(4, $english->syllables('Tanzania'));
        $this->assertSame(3, $english->syllables('safari'));
        $this->assertSame(3, $english->syllables('beautiful'));
        $this->assertSame(1, $english->syllables('climbed'));
        $this->assertSame(2, $english->syllables('wanted'));
        $this->assertSame(1, $english->syllables('make'));
        $this->assertSame(2, $english->syllables('little'));

        $spanish = Language::for('es');
        $this->assertSame(3, $spanish->syllables('montaña'));
        $this->assertSame(5, $spanish->syllables('aeropuerto'));
        $this->assertSame(2, $spanish->syllables('ciudad'));

        $french = Language::for('fr');
        $this->assertSame(1, $french->syllables('table'));
        $this->assertSame(2, $french->syllables('été'));
        $this->assertSame(3, $french->syllables('safaris'));

        $this->assertSame(2, Language::for('de')->syllables('Reise'));
        $this->assertSame(3, Language::for('de')->syllables('Gipfeltag'));
    }

    public function test_reading_ease_uses_each_languages_formula(): void
    {
        $this->assertEqualsWithDelta(206.835 - 1.015 * 10 - 84.6 * 1.5, Language::for('en')->readingEase(10, 1.5), 0.001);
        $this->assertEqualsWithDelta(207 - 1.015 * 10 - 73.6 * 1.5, Language::for('fr')->readingEase(10, 1.5), 0.001);
        $this->assertEqualsWithDelta(180 - 10 - 58.5 * 1.5, Language::for('de')->readingEase(10, 1.5), 0.001);
        $this->assertEqualsWithDelta(206.84 - 0.60 * 200 - 1.02 * 10, Language::for('es')->readingEase(10, 2), 0.001);
    }

    public function test_passive_voice_is_detected_in_each_language(): void
    {
        $words = fn (string $sentence) => array_map('mb_strtolower', Text::words($sentence));

        $this->assertTrue(Language::for('en')->isPassive($words('The lodge was built in 1990.')));
        $this->assertTrue(Language::for('en')->isPassive($words('Guests are warmly welcomed at the gate.')));
        $this->assertFalse(Language::for('en')->isPassive($words('We built the lodge in 1990.')));
        $this->assertTrue(Language::for('de')->isPassive($words('Die Lodge wurde 1990 gebaut.')));
        $this->assertTrue(Language::for('fr')->isPassive($words('Le parc a été créé en 1951.')));
        $this->assertFalse(Language::for('fr')->isPassive($words('Nous sommes allés au parc.')));
        $this->assertTrue(Language::for('es')->isPassive($words('El parque fue creado en 1951.')));
    }

    public function test_readability_flags_long_sentences_and_needs_enough_text(): void
    {
        $analyzer = new ContentAnalyzer;
        $long = str_repeat('This very long sentence keeps going and going with many words that make it difficult for any reader to follow along easily today. ', 10);
        $short = str_repeat('We drive out early. The lions are awake. You see them hunt. ', 10);

        $this->assertSame([], $analyzer->readabilityChecks($this->page(main: '<p>Too short to judge.</p>'), 'en'));
        $this->assertSame(SeoReport::BAD, collect($analyzer->readabilityChecks($this->page(main: "<p>{$long}</p>"), 'en'))->firstWhere('id', 'sentence_length')['status']);
        $this->assertSame(SeoReport::GOOD, collect($analyzer->readabilityChecks($this->page(main: "<p>{$short}</p>"), 'en'))->firstWhere('id', 'sentence_length')['status']);
    }

    public function test_repeated_sentence_openings_and_missing_subheadings(): void
    {
        $analyzer = new ContentAnalyzer;
        $text = str_repeat('Lions sleep by day. Lions hunt at night. Lions live in prides. ', 30);
        $checks = collect($analyzer->readabilityChecks($this->page(main: "<p>{$text}</p>"), 'en'));

        $this->assertSame(SeoReport::BAD, $checks->firstWhere('id', 'sentence_beginnings')['status']);
        $this->assertSame(SeoReport::BAD, $checks->firstWhere('id', 'subheadings')['status']);
    }

    public function test_transition_words_are_counted(): void
    {
        $with = str_repeat('However, the herds move north. For example, they cross the Mara. Then the rains come. ', 30);
        $without = str_repeat('The herds move north. They cross the Mara. Rain falls on the plains. ', 30);
        $analyzer = new ContentAnalyzer;

        $this->assertSame(SeoReport::GOOD, collect($analyzer->readabilityChecks($this->page(main: "<p>{$with}</p>"), 'en'))->firstWhere('id', 'transition_words')['status']);
        $this->assertSame(SeoReport::BAD, collect($analyzer->readabilityChecks($this->page(main: "<p>{$without}</p>"), 'en'))->firstWhere('id', 'transition_words')['status']);
    }

    protected function seoCheck(string $id, PageSnapshot $page, ?string $keyphrase = null): string
    {
        $check = collect((new ContentAnalyzer)->seoChecks($page, $keyphrase, 'en'))->firstWhere('id', $id);
        $this->assertNotNull($check, "No {$id} check");

        return $check['status'];
    }

    protected function page(
        string $title = 'A Page Title For Testing Purposes',
        ?string $description = 'A description that is long enough to be shown in Google results, with a reason to click and the topic of the page in it, for tests.',
        string $main = '<h1>Heading</h1><p>Some text.</p>',
        ?string $robots = 'index, follow',
        string $url = 'https://example.test/en/serengeti-safari',
    ): PageSnapshot {
        $head = '<title>'.e($title).'</title>'
            .($description !== null ? '<meta name="description" content="'.e($description).'">' : '')
            .'<link rel="canonical" href="'.$url.'">'
            .($robots ? '<meta name="robots" content="'.$robots.'">' : '')
            .'<meta property="og:image" content="https://example.test/og.jpg">';

        return PageSnapshot::fromHtml("<!DOCTYPE html><html><head>{$head}</head><body><header><p>Header</p></header><main>{$main}</main><footer><p>Footer</p></footer></body></html>", $url);
    }
}
