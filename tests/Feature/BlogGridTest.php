<?php

namespace Tests\Feature;

use App\Livewire\BlogGrid;
use App\Models\BlogPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BlogGridTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_blog_page_renders_the_live_grid_without_pagination_links(): void
    {
        $this->createPosts(1);

        $this->get(route('blog.index'))
            ->assertOk()
            ->assertSee('Safari Story 1')
            ->assertSeeLivewire(BlogGrid::class)
            ->assertDontSee('Showing');
    }

    public function test_load_more_appends_the_next_posts_on_the_same_page(): void
    {
        $this->createPosts(12);
        BlogPost::create(['title' => 'Hidden Draft', 'body' => 'Body', 'is_published' => false]);

        // The newest story is the feature; the grid shows eight more, then the rest.
        Livewire::test(BlogGrid::class)
            ->assertViewHas('featured', fn ($featured) => $featured->title === 'Safari Story 1')
            ->assertViewHas('posts', fn ($posts) => $posts->count() === 8)
            ->assertSee('Load More Stories')
            ->call('loadMore')
            ->assertViewHas('posts', fn ($posts) => $posts->count() === 11)
            ->assertDontSee('Load More Stories')
            ->assertDontSee('Hidden Draft');
    }

    public function test_stories_can_be_filtered_by_topic_reading_time_and_search(): void
    {
        BlogPost::create(['title' => 'Summit Night on Kilimanjaro', 'topic' => 'kilimanjaro', 'body' => 'Short.', 'is_published' => true, 'published_at' => now()]);
        BlogPost::create(['title' => 'Following the Herds', 'topic' => 'great-migration', 'body' => str_repeat('wildebeest ', 2400), 'is_published' => true, 'published_at' => now()->subDay()]);

        Livewire::test(BlogGrid::class)
            ->set('topic', 'kilimanjaro')
            ->assertSet('topic', 'kilimanjaro')
            ->assertViewHas('featured', null)
            ->assertSee('Summit Night on Kilimanjaro')
            ->assertDontSee('Following the Herds')
            ->call('clearFilters')
            ->set('length', 'long')
            ->assertSee('Following the Herds')
            ->assertDontSee('Summit Night on Kilimanjaro')
            ->call('clearFilters')
            ->set('search', 'herds')
            ->assertSee('Following the Herds')
            ->assertSee('1 story');
    }

    public function test_the_topic_filter_can_be_opened_from_a_link(): void
    {
        BlogPost::create(['title' => 'Summit Night on Kilimanjaro', 'topic' => 'kilimanjaro', 'body' => 'Short.', 'is_published' => true, 'published_at' => now()]);
        BlogPost::create(['title' => 'Following the Herds', 'topic' => 'great-migration', 'body' => 'Short.', 'is_published' => true, 'published_at' => now()->subDay()]);

        $this->get('/en/blog?topic=great-migration')
            ->assertOk()
            ->assertSee('Following the Herds')
            ->assertDontSee('Summit Night on Kilimanjaro');
    }

    private function createPosts(int $count): void
    {
        foreach (range(1, $count) as $day) {
            BlogPost::create([
                'title' => "Safari Story {$day}",
                'body' => 'Body',
                'is_published' => true,
                'published_at' => now()->subDays($day),
            ]);
        }
    }
}
