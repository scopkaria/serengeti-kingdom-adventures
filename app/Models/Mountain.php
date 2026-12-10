<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasStandardMediaConversions;
use Database\Factories\MountainFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
use Spatie\Translatable\HasTranslations;

/**
 * One of Tanzania's mountains, with its own page (/mountains/{slug}) and climbing routes.
 */
class Mountain extends Model implements HasMedia
{
    /** @use HasFactory<MountainFactory> */
    use HasFactory, HasSeo, HasSlug, HasStandardMediaConversions, HasTranslations, InteractsWithMedia {
        HasStandardMediaConversions::registerMediaConversions insteadof InteractsWithMedia;
    }

    /**
     * Fields stored per language (en, fr, de, es).
     *
     * @var array<int, string>
     */
    public array $translatable = ['name', 'tagline', 'summary', 'description', 'location', 'best_time', 'key_facts', 'faqs', 'meta_title', 'meta_description', 'focus_keyphrase'];

    protected $fillable = [
        'name', 'slug', 'tagline', 'summary', 'description', 'elevation_m', 'location', 'best_time',
        'latitude', 'longitude', 'key_facts', 'faqs', 'is_published', 'sort_order',
        'meta_title', 'meta_description', 'focus_keyphrase', 'og_image', 'canonical_url', 'noindex',
    ];

    protected function casts(): array
    {
        return [
            'elevation_m' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'is_published' => 'boolean',
            'noindex' => 'boolean',
        ];
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug')
            ->doNotGenerateSlugsOnUpdate();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('hero')->singleFile();
        $this->addMediaCollection('gallery');
        $this->addMediaCollection('og_image')->singleFile();
    }

    public function routes(): HasMany
    {
        return $this->hasMany(MountainRoute::class)->orderBy('sort_order')->orderBy('id');
    }

    public function publishedRoutes(): HasMany
    {
        return $this->routes()->where('is_published', true);
    }

    /**
     * Elevation as visitors read it: "5,895 m (19,341 ft)".
     */
    public function elevationLabel(): ?string
    {
        if (! $this->elevation_m) {
            return null;
        }

        return number_format($this->elevation_m).' m ('.number_format((int) round($this->elevation_m * 3.28084)).' ft)';
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    protected function seoFallbackDescription(): ?string
    {
        return $this->summary ?: ($this->description ? Str::limit(strip_tags($this->description), 160, '') : null);
    }

    protected function seoFallbackUrl(): string
    {
        return route('mountains.show', $this->slug);
    }
}
