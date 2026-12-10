<?php

namespace Tests\Feature;

use App\Livewire\DestinationsGrid;
use App\Models\Destination;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DestinationsGridTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_destinations_page_renders_the_live_grid(): void
    {
        Destination::factory()->create(['name' => 'Serengeti National Park', 'is_published' => true]);

        $this->get(route('destinations.index'))
            ->assertOk()
            ->assertSee('Serengeti National Park')
            ->assertSeeLivewire(DestinationsGrid::class);
    }

    public function test_it_shows_only_the_first_page_until_more_is_loaded(): void
    {
        Destination::factory()->count(15)->create(['is_published' => true]);
        Destination::factory()->create(['is_published' => false]);

        Livewire::test(DestinationsGrid::class)
            ->assertViewHas('destinations', fn ($destinations) => $destinations->count() === 12)
            ->assertViewHas('hasMore', true)
            ->call('loadMore')
            ->assertViewHas('destinations', fn ($destinations) => $destinations->count() === 15)
            ->assertViewHas('hasMore', false);
    }

    public function test_unpublished_destinations_never_show(): void
    {
        Destination::factory()->create(['name' => 'Hidden Spot', 'is_published' => false]);

        Livewire::test(DestinationsGrid::class)
            ->assertDontSee('Hidden Spot');
    }
}
