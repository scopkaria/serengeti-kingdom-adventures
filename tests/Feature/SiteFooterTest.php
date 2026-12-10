<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteFooterTest extends TestCase
{
    use RefreshDatabase;

    public function test_footer_shows_copyright_range_and_developer_credit(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('&copy; '.now()->year.' Serengeti Kingdom Adventures', false)
            ->assertSee('href="https://twncolors.com"', false)
            ->assertSee('Town Colors');
    }
}
