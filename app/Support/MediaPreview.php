<?php

namespace App\Support;

use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Preview pictures for any media library file. Images use their resized versions; videos
 * use their poster (a still frame saved with the video, in the custom property
 * "poster_id"), since the server has no video tools to make thumbnails itself.
 */
class MediaPreview
{
    public static function isVideo(?Media $media): bool
    {
        return $media !== null && str_starts_with((string) $media->mime_type, 'video/');
    }

    /**
     * A picture URL for the file (null for a video without a poster).
     */
    public static function url(?Media $media, string $conversion = 'thumb'): ?string
    {
        if (! $media) {
            return null;
        }

        if (static::isVideo($media)) {
            return static::poster($media, $conversion);
        }

        return $media->hasGeneratedConversion($conversion) ? $media->getUrl($conversion) : $media->getUrl();
    }

    /**
     * The still frame shown before a video plays.
     */
    public static function poster(Media $video, string $conversion = 'hero'): ?string
    {
        $posterId = $video->getCustomProperty('poster_id');
        $poster = $posterId ? Media::query()->find($posterId) : null;

        if (! $poster) {
            return null;
        }

        return $poster->hasGeneratedConversion($conversion) ? $poster->getUrl($conversion) : $poster->getUrl();
    }

    public static function alt(?Media $media, string $fallback = ''): string
    {
        return $media?->getCustomProperty('alt_text') ?: ($fallback ?: (string) $media?->name);
    }
}
