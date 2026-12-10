<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_admin_user_menu_has_a_visit_site_link_that_opens_in_a_new_tab(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Visit Site')
            ->assertSee('target="_blank"', false)
            ->assertSee(route('home'), false);
    }

    public function test_admin_pages_render(): void
    {
        $user = User::factory()->create();

        $paths = [
            'tours', 'tours/create',
            'destinations', 'destinations/create',
            'accommodations', 'accommodations/create',
            'blog-posts', 'blog-posts/create',
            'testimonials', 'testimonials/create',
            'team-members', 'team-members/create',
            'inquiries', 'inquiries/create',
            'travellers',
            'mountains', 'mountains/create',
            'mountain-routes', 'mountain-routes/create',
            'redirects', 'redirects/create',
            'tour-categories', 'tour-categories/create',
            'pages', 'pages/create',
            'media-library-items',
            'manage-settings',
            'manage-homepage',
            'manage-site-images',
            'manage-cycling-page',
            'bike-rides', 'bike-rides/create',
            'add-ons', 'add-ons/create',
            'cultures', 'cultures/create',
            'manage-experience-pages',
            'upload-media',
            'subscribers',
            'email-campaigns', 'email-campaigns/create',
            'promotions', 'promotions/create',
            'email-marketing-settings',
            'manage-packing-list',
            'seo-dashboard',
            'seo-pages',
            'seo-settings',
            'users', 'users/create',
            'profile',
        ];

        foreach ($paths as $path) {
            $response = $this->actingAs($user)->get("/admin/{$path}");
            $this->assertTrue(
                $response->status() < 500,
                "GET /admin/{$path} returned {$response->status()}"
            );
        }
    }

    public function test_a_logged_in_user_can_open_the_admin_panel_outside_local_env(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertOk();
    }
}
