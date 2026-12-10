<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageToursPages;
use App\Models\BlogPost;
use App\Models\Tour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_listing_pages_show_their_about_text(): void
    {
        $this->get('/en/trekking')
            ->assertOk()
            ->assertSee(ManageToursPages::defaults()['tours_trekking_body_heading'])
            ->assertSee('Five experienced crew members for every trekker', false);
    }
}
