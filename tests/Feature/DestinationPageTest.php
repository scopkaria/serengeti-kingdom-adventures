<?php

namespace Tests\Feature;

use App\Models\Destination;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DestinationPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_destination_page_shows_tagline_key_facts_highlights_and_faqs_with_structured_data(): void
    {
        $destination = Destination::factory()->create([
            'name' => 'Central Serengeti',
            'tagline' => 'The heart of the Serengeti.',
            'highlights' => '<ul><li><strong>Leopards</strong>Along the Seronera River.</li></ul>',
            'key_facts' => [['label' => 'Nearest airstrip', 'value' => 'Seronera']],
            'faqs' => [['question' => 'Is it good all year?', 'answer' => 'Yes, wildlife stays year-round.']],
        ]);

        $this->get(route('destinations.show', $destination->slug))
            ->assertOk()
            ->assertSee('The heart of the Serengeti.')
            ->assertSee('Nearest airstrip')
            ->assertSee('Highlights of Central Serengeti')
            ->assertSee('Is it good all year?')
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('"@type":"TouristDestination"', false);
    }

    public function test_destination_videos_are_shown_with_their_titles(): void
    {
        Storage::fake('public');
        $destination = Destination::factory()->create(['name' => 'Ngorongoro Crater']);
        $destination->addMedia(UploadedFile::fake()->create('rhinos.mp4', 100, 'video/mp4'))
            ->usingName('Rhinos in the crater')
            ->toMediaCollection('videos');

        $this->get(route('destinations.show', $destination->slug))
            ->assertOk()
            ->assertSee('Ngorongoro Crater on Film')
            ->assertSee('Rhinos in the crater')
            ->assertSee('rhinos.mp4');
    }

    public function test_long_titles_are_not_suffixed_with_the_brand(): void
    {
        $destination = Destination::factory()->create(['meta_title' => 'Lake Manyara National Park Safari | Tree-Climbing Lions']);

        $this->get(route('destinations.show', $destination->slug))
            ->assertSee('<title>Lake Manyara National Park Safari | Tree-Climbing Lions</title>', false);
    }

}
