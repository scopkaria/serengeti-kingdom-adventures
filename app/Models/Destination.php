<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasStandardMediaConversions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
use Spatie\Translatable\HasTranslations;

class Destination extends Model implements HasMedia
{
    use HasFactory, HasSeo, HasSlug, HasStandardMediaConversions, HasTranslations, InteractsWithMedia {
        HasStandardMediaConversions::registerMediaConversions insteadof InteractsWithMedia;
    }

    /**
     * Fields stored per language (en, fr, de, es).
     *
     * @var array<int, string>
     */
    public array $translatable = ['name', 'tagline', 'description', 'highlights', 'best_time_to_visit', 'key_facts', 'faqs', 'meta_title', 'meta_description', 'focus_keyphrase'];

    protected $fillable = [
        'name', 'slug', 'country', 'latitude', 'longitude', 'tagline', 'description', 'highlights', 'best_time_to_visit',
        'key_facts', 'faqs', 'is_featured', 'is_published', 'legacy_wp_id',
        'meta_title', 'meta_description', 'focus_keyphrase', 'og_image', 'canonical_url', 'noindex',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'is_published' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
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
        $this->addMediaCollection('videos');
        $this->addMediaCollection('og_image')->singleFile();
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /**
     * This destination as a point on a site map.
     *
     * @return array{lat: float, lng: float, name: string, url: string, image: ?string}
     */
    public function mapPoint(): array
    {
        return [
            'lat' => (float) $this->latitude,
            'lng' => (float) $this->longitude,
            'name' => (string) $this->name,
            'url' => route('destinations.show', $this->slug),
            'image' => $this->getFirstMediaUrl('gallery', 'thumb') ?: null,
        ];
    }

    public function tours(): BelongsToMany
    {
        return $this->belongsToMany(Tour::class, 'tour_destination');
    }

    public function accommodations(): HasMany
    {
        return $this->hasMany(Accommodation::class);
    }

    protected function seoFallbackDescription(): ?string
    {
        return $this->description ? Str::limit(strip_tags($this->description), 160, '') : null;
    }

    protected function seoFallbackUrl(): string
    {
        return route('destinations.show', $this->slug);
    }
}
