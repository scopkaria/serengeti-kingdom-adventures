<?php

namespace Tests\Feature;

use App\Models\Destination;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaConversionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    /**
     * @return array{0: int, 1: int, mime: string}
     */
    protected function conversionInfo(string $path): array
    {
        return getimagesize(Storage::disk('public')->path($path));
    }

    public function test_a_phone_photo_keeps_its_full_resolution_and_is_never_enlarged(): void
    {
        $media = Destination::factory()->create()
            ->addMedia(UploadedFile::fake()->image('lions.jpg', 1080, 810))
            ->toMediaCollection('gallery');

        foreach (['card', 'hero'] as $conversion) {
            $info = $this->conversionInfo($media->getPathRelativeToRoot($conversion));

            $this->assertSame([1080, 810], [$info[0], $info[1]], $conversion);
            $this->assertSame('image/webp', $info['mime'], $conversion);
        }
    }

    public function test_large_photos_are_sized_for_retina_screens_and_emails_get_a_jpeg(): void
    {
        $media = Destination::factory()->create()
            ->addMedia(UploadedFile::fake()->image('crater.jpg', 4000, 3000))
            ->toMediaCollection('gallery');

        $card = $this->conversionInfo($media->getPathRelativeToRoot('card'));
        $hero = $this->conversionInfo($media->getPathRelativeToRoot('hero'));
        $email = $this->conversionInfo($media->getPathRelativeToRoot('email'));

        $this->assertSame([1200, 900], [$card[0], $card[1]]);
        $this->assertSame([2133, 1600], [$hero[0], $hero[1]]);
        $this->assertSame('image/jpeg', $email['mime']);
        $this->assertSame(1200, $email[0]);
    }
}
