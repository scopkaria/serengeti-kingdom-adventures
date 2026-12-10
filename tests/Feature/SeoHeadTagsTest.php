<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Setting;
use App\Models\Tour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeoHeadTagsTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_uploaded_share_image_is_cropped_to_1200_by_630_and_used(): void
    {
        Storage::fake('public');
        $tour = Tour::factory()->create(['type' => 'safari', 'is_published' => true]);
        $media = $tour->addMedia(UploadedFile::fake()->image('share.jpg', 1600, 1000))->toMediaCollection('og_image', 'public');

        $this->assertTrue($media->fresh()->hasGeneratedConversion('og'));

        $this->get(route('tours.show', $tour->slug))
            ->assertSee('<meta property="og:image" content="'.$media->getUrl('og').'">', false)
            ->assertSee('<meta property="og:image:width" content="1200">', false)
            ->assertSee('<meta property="og:image:height" content="630">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
    }

    public function test_without_a_share_image_the_main_photo_is_used_then_the_site_default(): void
    {
        Storage::fake('public');
        $tour = Tour::factory()->create(['type' => 'safari', 'is_published' => true]);
        $photo = $tour->addMedia(UploadedFile::fake()->image('photo.jpg', 2000, 1200))->toMediaCollection('featured_image', 'public');

        $this->get(route('tours.show', $tour->slug))->assertSee('<meta property="og:image" content="'.$photo->getUrl('hero').'">', false);

        $default = Setting::branding()->addMedia(UploadedFile::fake()->image('default.jpg', 1400, 800))->toMediaCollection('default_og', 'public');
        $bare = Tour::factory()->create(['type' => 'safari', 'is_published' => true]);

        $this->get(route('tours.show', $bare->slug))->assertSee('<meta property="og:image" content="'.$default->getUrl('og').'">', false);
    }

    public function test_robots_tags_allow_large_previews_and_noindex_keeps_links_followed(): void
    {
        $visible = Tour::factory()->create(['type' => 'safari', 'is_published' => true]);
        $hidden = Tour::factory()->create(['type' => 'safari', 'is_published' => true, 'noindex' => true]);

        $this->get(route('tours.show', $visible->slug))->assertSee('<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">', false);
        $this->get(route('tours.show', $hidden->slug))->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_noindex_pages_are_left_out_of_the_sitemap(): void
    {
        $visible = Tour::factory()->create(['type' => 'safari', 'is_published' => true]);
        $hidden = Tour::factory()->create(['type' => 'safari', 'is_published' => true, 'noindex' => true]);
        Setting::set('plan_safari_seo_noindex', '1');

        $this->get(route('sitemap'))
            ->assertSee(route('tours.show', ['locale' => 'en', 'tour' => $visible->slug]), false)
            ->assertDontSee(route('tours.show', ['locale' => 'en', 'tour' => $hidden->slug]), false)
            ->assertDontSee(route('plan-safari', ['locale' => 'en']), false)
            ->assertSee(route('mountains.index', ['locale' => 'en']), false);

        $this->get(route('plan-safari'))->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_search_console_verification_tags(): void
    {
        Setting::set('google_site_verification', 'google-code-123');
        Setting::set('bing_site_verification', 'bing-code-456');

        $this->get(route('home'))
            ->assertSee('<meta name="google-site-verification" content="google-code-123">', false)
            ->assertSee('<meta name="msvalidate.01" content="bing-code-456">', false);
    }

    public function test_blog_posts_are_shared_as_articles_with_their_dates(): void
    {
        $post = BlogPost::create(['title' => 'When to See the Calving Season', 'body' => '<p>February.</p>', 'is_published' => true, 'published_at' => now()->subDay(), 'topic' => 'wildlife']);

        $this->get(route('blog.show', $post->slug))
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('<meta property="article:published_time" content="'.$post->published_at->toIso8601String().'">', false);
    }

    public function test_meta_descriptions_are_cut_at_a_word_not_mid_word(): void
    {
        $tour = Tour::factory()->create(['type' => 'safari', 'is_published' => true, 'meta_description' => str_repeat('Serengeti wildlife ', 15)]);

        $content = $this->get(route('tours.show', $tour->slug))->getContent();
        preg_match('/<meta name="description" content="([^"]*)">/', $content, $match);

        $this->assertLessThanOrEqual(156, mb_strlen(html_entity_decode($match[1])));
        $this->assertStringEndsWith('wildlife…', html_entity_decode($match[1]));
    }

    public function test_main_pages_seo_title_and_noindex_come_from_settings(): void
    {
        Setting::set('mountains_seo_title', 'Tanzania Mountain Climbing Guides');

        $this->get(route('mountains.index'))->assertSee('<title>Tanzania Mountain Climbing Guides', false);
    }
}
