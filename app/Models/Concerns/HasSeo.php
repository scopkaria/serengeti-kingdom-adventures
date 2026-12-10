<?php

namespace App\Models\Concerns;

use App\Models\SeoReport;
use App\Support\Locales;
use App\Support\Seo\SeoTarget;
use App\Support\Seo\StaticPages;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

trait HasSeo
{
    public function seoTitle(): string
    {
        return $this->meta_title ?: $this->seoFallbackTitle();
    }

    public function seoDescription(): ?string
    {
        return $this->meta_description ?: $this->seoFallbackDescription();
    }

    public function seoCanonicalUrl(): string
    {
        // A custom canonical is written for the main language only; translated pages are
        // canonical to themselves so each language can be indexed.
        return app()->getLocale() === Locales::default() && $this->canonical_url
            ? $this->canonical_url
            : $this->seoFallbackUrl();
    }

    /**
     * The public address of this record in the current language.
     */
    public function seoPageUrl(): string
    {
        return $this->seoFallbackUrl();
    }

    public function focusKeyphrase(string $locale): ?string
    {
        $value = method_exists($this, 'getTranslation')
            ? $this->getTranslation('focus_keyphrase', $locale, false)
            : $this->focus_keyphrase;

        return filled($value) ? trim((string) $value) : null;
    }

    /**
     * The share image for social networks: the uploaded share image (cropped to
     * 1200×630), else the page's main photo, else the site default.
     */
    public function seoImageUrl(): ?string
    {
        if ($media = $this->getFirstMedia('og_image')) {
            return $media->hasGeneratedConversion('og') ? $media->getUrl('og') : $media->getUrl();
        }

        if ($this->og_image) {
            return $this->og_image;
        }

        foreach (['featured_image', 'hero', 'gallery'] as $collection) {
            if ($media = $this->getFirstMedia($collection)) {
                return $media->hasGeneratedConversion('hero') ? $media->getUrl('hero') : $media->getUrl();
            }
        }

        return StaticPages::defaultOgImageUrl();
    }

    /**
     * @return array<int, string>
     */
    public function shareImageCollections(): array
    {
        return ['og_image'];
    }

    public function seoReports(): MorphMany
    {
        return $this->morphMany(SeoReport::class, 'subject');
    }

    /**
     * The analysis of the main-language page (for admin lists).
     */
    public function seoReport(): MorphOne
    {
        return $this->morphOne(SeoReport::class, 'subject')->where('locale', Locales::default());
    }

    public function seoTarget(): SeoTarget
    {
        return SeoTarget::forModel($this);
    }

    protected function seoFallbackTitle(): string
    {
        return $this->title ?? $this->name ?? config('app.name');
    }

    protected function seoFallbackDescription(): ?string
    {
        return $this->excerpt ?? null;
    }

    abstract protected function seoFallbackUrl(): string;
}
