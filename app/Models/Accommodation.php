<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasStandardMediaConversions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
use Spatie\Translatable\HasTranslations;

class Accommodation extends Model implements HasMedia
{
    use HasSeo, HasSlug, HasStandardMediaConversions, HasTranslations, InteractsWithMedia {
        HasStandardMediaConversions::registerMediaConversions insteadof InteractsWithMedia;
    }

    /**
     * Fields stored per language (en, fr, de, es).
     *
     * @var array<int, string>
     */
    public array $translatable = ['description', 'amenities', 'meta_title', 'meta_description', 'focus_keyphrase'];

    protected $fillable = [
        'name', 'slug', 'destination_id', 'star_rating', 'description', 'amenities',
        'is_published', 'legacy_wp_id',
        'meta_title', 'meta_description', 'focus_keyphrase', 'og_image', 'canonical_url', 'noindex',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'noindex' => 'boolean',
    ];

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug')
            ->doNotGenerateSlugsOnUpdate();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('gallery');
        $this->addMediaCollection('og_image')->singleFile();
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    protected function seoFallbackDescription(): ?string
    {
        return $this->description ? Str::limit(strip_tags($this->description), 160, '') : null;
    }

    protected function seoFallbackUrl(): string
    {
        return route('accommodation.show', $this->slug);
    }
}
