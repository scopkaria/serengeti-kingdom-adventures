<?php

namespace Tests\Feature;

use App\Livewire\ToursGrid;
use App\Models\Tour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ToursGridTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_safaris_page_renders_the_live_grid(): void
    {
        Tour::factory()->create(['name' => 'Northern Serengeti Safari', 'type' => 'safari', 'is_published' => true]);

        $this->get(route('tours.index'))
            ->assertOk()
            ->assertSee('Northern Serengeti Safari')
            ->assertSeeLivewire(ToursGrid::class);
    }

    public function test_it_shows_only_the_first_page_until_more_is_loaded(): void
    {
        Tour::factory()->count(15)->create(['type' => 'safari', 'is_published' => true]);
        Tour::factory()->create(['type' => 'trekking', 'is_published' => true]);

        Livewire::test(ToursGrid::class, ['types' => ['safari', 'combo']])
            ->assertViewHas('tours', fn ($tours) => $tours->count() === 12)
            ->assertViewHas('hasMore', true)
            ->call('loadMore')
            ->assertViewHas('tours', fn ($tours) => $tours->count() === 15)
            ->assertViewHas('hasMore', false);
    }

    public function test_it_only_shows_tours_of_the_given_types(): void
    {
        Tour::factory()->create(['name' => 'Kilimanjaro Climb', 'type' => 'trekking', 'is_published' => true]);
        Tour::factory()->create(['name' => 'Serengeti Safari', 'type' => 'safari', 'is_published' => true]);

        Livewire::test(ToursGrid::class, ['types' => ['trekking']])
            ->assertSee('Kilimanjaro Climb')
            ->assertDontSee('Serengeti Safari');
    }
}
