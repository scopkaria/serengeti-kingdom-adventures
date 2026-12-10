<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogJournalTest extends TestCase
{
    use RefreshDatabase;

    protected function story(array $attributes = []): BlogPost
    {
        return BlogPost::create($attributes + [
            'title' => 'Best Time to Visit Tanzania',
            'is_published' => true,
            'published_at' => now(),
            'body' => '<p>Intro.</p>',
        ]);
    }

    public function test_the_article_gets_section_anchors_and_drops_a_heading_that_repeats_the_title(): void
    {
        $post = $this->story([
            'body' => '<h2 data-start="1">Best Time to Visit Tanzania</h2><p data-end="2">Tanzania is a year-round destination for safaris and beaches alike, whatever the month.</p><h2>The Dry Season</h2><p>June to October.</p><h2>The Green Season</h2><p>April and May.</p>',
        ]);

        $article = $post->article();

        $this->assertSame(['the-dry-season', 'the-green-season'], array_column($article['headings'], 'id'));
        $this->assertStringNotContainsString('<h2>Best Time to Visit Tanzania</h2>', $article['html']);
        $this->assertStringNotContainsString('data-', $article['html']);
        $this->assertStringContainsString('id="the-dry-season"', $article['html']);
    }

    public function test_pasted_web_pages_are_cleaned_and_loose_text_becomes_paragraphs(): void
    {
        $post = $this->story([
            'title' => 'Great Migration Safari',
            'excerpt' => 'Great Migration Safari | Serengeti Kingdom Adventures Witness the migration',
            'body' => '<!-- wp:html --><meta name="description" content="x"><title>Great Migration Safari | Serengeti Kingdom Adventures</title><style>p{color:red}</style><header style="background:url(https://yourwebsite.com/x.jpg)"><h2>Plan Ahead</h2></header>The Great Migration is one of the most awe-inspiring wildlife events on <strong>Earth</strong>, with over a million wildebeest on the move.',
        ]);

        $html = $post->article()['html'];

        $this->assertStringNotContainsString('<meta', $html);
        $this->assertStringNotContainsString('<style', $html);
        $this->assertStringNotContainsString('yourwebsite.com', $html);
        $this->assertStringNotContainsString('<header', $html);
        $this->assertStringContainsString('<p>The Great Migration is one of the most awe-inspiring wildlife events on <strong>Earth</strong>', $html);
        $this->assertStringStartsWith('The Great Migration is one of', $post->standfirst());
    }

    public function test_the_journal_index_features_the_latest_story_and_lists_the_rest(): void
    {
        $this->story(['title' => 'An Older Story', 'slug' => 'older', 'published_at' => now()->subWeek(), 'excerpt' => 'Older excerpt about the Serengeti plains.']);
        $this->story(['title' => 'The Newest Story', 'slug' => 'newest', 'excerpt' => 'Fresh from the Serengeti this week.']);

        $this->get('/en/blog')
            ->assertOk()
            ->assertSeeInOrder(['Latest', 'The Newest Story', 'An Older Story'])
            ->assertSee('min read');
    }

    public function test_an_article_shows_contents_sharing_and_neighbouring_stories(): void
    {
        $older = $this->story(['title' => 'An Older Story', 'slug' => 'older', 'published_at' => now()->subWeek()]);
        $post = $this->story([
            'title' => 'Climbing Kilimanjaro',
            'slug' => 'climbing-kilimanjaro',
            'body' => '<p>Kilimanjaro rises above the plains of northern Tanzania, and every climber remembers summit night.</p><h2>Choosing a Route</h2><p>Seven routes.</p><h2>Summit Night</h2><p>Start at midnight.</p>',
        ]);

        $this->get('/en/blog/climbing-kilimanjaro')
            ->assertOk()
            ->assertSee('In this story')
            ->assertSee('href="#choosing-a-route"', false)
            ->assertSee('Share this story')
            ->assertSee('https://wa.me/?text=', false)
            ->assertSee('In this article · 2 sections')
            ->assertSee('Previous story')
            ->assertSee(route('blog.show', $older->slug));
    }
}
