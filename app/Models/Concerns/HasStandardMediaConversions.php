<?php

namespace App\Models\Concerns;

use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

trait HasStandardMediaConversions
{
    /**
     * Sized for sharp display on high-density (retina) screens: cards are shown up to about
     * 600 CSS pixels wide and heroes span the screen, so each is twice that. Fit::Max keeps the
     * photo's own shape and never enlarges a smaller original (which would only blur it); the
     * pages crop to the slot with object-fit: cover.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->fit(Fit::Max, 400, 400)->format('webp')->quality(80);
        $this->addMediaConversion('card')->fit(Fit::Max, 1200, 1200)->format('webp')->quality(82);
        $this->addMediaConversion('hero')->fit(Fit::Max, 2560, 1600)->format('webp')->quality(82);

        // Emails stay JPEG: Outlook and some other mail apps cannot show WebP.
        $this->addMediaConversion('email')->fit(Fit::Max, 1200, 1200)->format('jpg')->quality(82);

        // Social share images: exactly 1200×630, the size Facebook, LinkedIn and X expect.
        if (method_exists($this, 'shareImageCollections')) {
            $this->addMediaConversion('og')
                ->fit(Fit::Crop, 1200, 630)
                ->performOnCollections(...$this->shareImageCollections());
        }
    }
}
