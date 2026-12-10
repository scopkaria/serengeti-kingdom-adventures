<?php

namespace Tests\Feature;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_pages_render_with_no_content(): void
    {
        foreach (['/', '/tours', '/trekking', '/zanzibar', '/destinations', '/accommodation', '/blog', '/plan-safari'] as $path) {
            $this->get('/en'.rtrim($path, '/'))->assertOk();
        }
    }

    public function test_a_bespoke_page_uses_its_custom_layout_instead_of_the_generic_prose_template(): void
    {
        Page::create([
            'title' => 'About Us',
            'slug' => 'about-us',
            'body' => '<p>Responsible safari travel opens this page.</p><p>unused-body-marker</p>',
            'meta_description' => 'About page meta description.',
            'is_published' => true,
        ]);

        $response = $this->get('/en/about-us');

        // Only the body's opening line is used, as the lead under the page header.
        $response->assertOk();
        $response->assertSee('Responsible safari travel opens this page.');
        $response->assertDontSee('unused-body-marker');
        $response->assertSee('Born in the Kingdom of the Wild');
        $this->assertSame(1, substr_count($response->getContent(), '<h1'));
    }

    public function test_a_generic_page_renders_its_body_through_the_prose_template(): void
    {
        Page::create([
            'title' => 'A Generic Page',
            'slug' => 'a-generic-page',
            'body' => '<p>Some generic page content.</p>',
            'is_published' => true,
        ]);

        $response = $this->get('/en/a-generic-page');

        $response->assertOk();
        $response->assertSee('Some generic page content.');
        $this->assertSame(1, substr_count($response->getContent(), '<h1'));
    }

    public function test_unpublished_pages_404(): void
    {
        Page::create([
            'title' => 'Draft Page',
            'slug' => 'draft-page',
            'body' => '<p>Draft.</p>',
            'is_published' => false,
        ]);

        $this->get('/en/draft-page')->assertNotFound();
    }
}
