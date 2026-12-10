<?php

namespace App\Models;

use App\Models\Concerns\HasStandardMediaConversions;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Carrier model for media uploaded directly into the admin Media Library
 * rather than attached to a specific content record (Tour, Destination,
 * etc.) — WordPress calls these "unattached" attachments. Every upload
 * made from the Media Library's "Add New" button lives in the 'library'
 * collection on this single row until it's reused elsewhere via the
 * "Choose from Library" picker, which copies the Media row onto the
 * target content record instead of moving it.
 */
class MediaLibraryEntry extends Model implements HasMedia
{
    use HasStandardMediaConversions, InteractsWithMedia {
        HasStandardMediaConversions::registerMediaConversions insteadof InteractsWithMedia;
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('library');
    }

    public static function singleton(): self
    {
        return static::query()->firstOrCreate([]);
    }
}
