<?php

namespace Tests\Feature;

use App\Models\MediaLibraryEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\Conversions\Jobs\PerformConversionsJob;
use Tests\TestCase;

class MediaConversionsRunSynchronouslyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Production (shared cPanel hosting) has no queue worker anywhere — nothing ever
     * runs `php artisan queue:work` or `schedule:run`. If media conversions were
     * dispatched to the queue (the package default), the job would sit in the `jobs`
     * table forever and every thumb/card/hero image on the site would stay broken.
     */
    public function test_media_conversions_are_not_queued_by_default(): void
    {
        $this->assertFalse(config('media-library.queue_conversions_by_default'));
    }

    public function test_uploading_media_generates_its_conversions_immediately_without_a_queue_worker(): void
    {
        Storage::fake('public');
        Queue::fake();

        $media = MediaLibraryEntry::singleton()
            ->addMedia(UploadedFile::fake()->image('photo.jpg', 2000, 1200))
            ->toMediaCollection('library', 'public');

        Queue::assertNotPushed(PerformConversionsJob::class);
        $this->assertTrue($media->fresh()->hasGeneratedConversion('thumb'));
        $this->assertTrue($media->fresh()->hasGeneratedConversion('card'));
    }
}
