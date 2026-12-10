<?php

namespace Tests\Feature;

use App\Models\Destination;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteHeaderTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_has_home_link_destinations_menu_and_mobile_menu(): void
    {
        Destination::factory()->create(['name' => 'Lake Natron', 'slug' => 'lake-natron']);
        Destination::factory()->create(['name' => 'Hidden Place', 'is_published' => false]);

        $this->get(route('blog.index'))
            ->assertOk()
            ->assertSee('href="'.route('home').'"', false)
            ->assertSee('Lake Natron')
            ->assertDontSee('Hidden Place')
            ->assertSee('id="mobile-menu"', false)
            ->assertSee('aria-label="Chat on WhatsApp"', false);
    }

    public function test_destinations_menu_lists_every_published_destination(): void
    {
        Destination::factory()->count(17)->create(['is_featured' => false]);
        Destination::factory()->create(['name' => 'Mkomazi National Park', 'slug' => 'mkomazi-national-park', 'is_featured' => false]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('destinations.show', 'mkomazi-national-park'), false);
    }

    public function test_the_menu_has_five_sections_each_opening_a_panel_of_topics(): void
    {
        $html = $this->get(route('home'))->getContent();

        foreach (['safaris', 'kilimanjaro', 'zanzibar', 'about'] as $section) {
            $this->assertStringContainsString('aria-controls="menu-'.$section.'"', $html);
            $this->assertStringContainsString('data-menu-panel="'.$section.'"', $html);
        }

        // Panels are as wide as the header: no fixed widths that could widen the page.
        $this->assertStringNotContainsString('w-[52rem]', $html);
    }

    public function test_current_section_is_marked_active(): void
    {
        $this->assertMatchesRegularExpression('/aria-current="page"\s*>Home</', $this->get(route('home'))->getContent());
        // The blog sits in the About menu, which is marked as the current section.
        $this->assertMatchesRegularExpression('/aria-controls="menu-about"\s*data-active/', $this->get(route('blog.index'))->getContent());
    }
}
