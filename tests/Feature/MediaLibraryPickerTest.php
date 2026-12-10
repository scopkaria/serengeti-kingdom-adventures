<?php

namespace Tests\Feature;

use App\Livewire\MediaLibraryPicker;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MediaLibraryPickerTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_copy_existing_media_onto_another_tour(): void
    {
        // Media Library writes to the real 'public' disk unless this is faked —
        // without it, tests leave orphaned files behind under the real
        // storage/app/public, colliding with real media of the same auto-increment id.
        Storage::fake('public');

        $this->actingAs(User::factory()->create());

        $sourceTour = Tour::factory()->create(['type' => 'safari']);
        $sourceTour->addMedia(UploadedFile::fake()->image('lion.jpg'))->toMediaCollection('featured_image');

        $targetTour = Tour::factory()->create(['type' => 'safari']);
        $this->assertCount(0, $targetTour->getMedia('featured_image'));

        $mediaId = $sourceTour->getFirstMedia('featured_image')->id;

        Livewire::test(MediaLibraryPicker::class, [
            'targetType' => Tour::class,
            'targetId' => $targetTour->id,
            'targetCollection' => 'featured_image',
        ])->call('choose', $mediaId);

        $this->assertCount(1, $targetTour->fresh()->getMedia('featured_image'));
        // The source's own media should be untouched (copy, not move).
        $this->assertCount(1, $sourceTour->fresh()->getMedia('featured_image'));
    }
}
