<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasStandardMediaConversions;
use Database\Factories\CultureFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
use Spatie\Translatable\HasTranslations;

/**
 * One of the peoples of Tanzania (Maasai, Datoga, Hadzabe and others), with its own page
 * (/culture/{slug}) and the destinations where guests can meet them.
 */
class Culture extends Model implements HasMedia
{
    /** @use HasFactory<CultureFactory> */
    use HasFactory, HasSeo, HasSlug, HasStandardMediaConversions, HasTranslations, InteractsWithMedia {
        HasStandardMediaConversions::registerMediaConversions insteadof InteractsWithMedia;
    }

    /**
     * Fields stored per language (en, fr, de, es).
     *
     * @var array<int, string>
     */
    public array $translatable = ['name', 'tagline', 'summary', 'description', 'key_facts', 'faqs', 'meta_title', 'meta_description', 'focus_keyphrase'];

    protected $fillable = [
        'name', 'slug', 'tagline', 'summary', 'description', 'key_facts', 'faqs', 'is_published', 'sort_order',
        'meta_title', 'meta_description', 'focus_keyphrase', 'og_image', 'canonical_url', 'noindex',
    ];

    protected function casts(): array
    {
        return [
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
        $this->addMediaCollection('featured_image')->singleFile();
        $this->addMediaCollection('gallery');
        $this->addMediaCollection('og_image')->singleFile();
    }

    public function destinations(): BelongsToMany
    {
        return $this->belongsToMany(Destination::class)->withPivot('sort_order')->orderByPivot('sort_order');
    }

    /**
     * The published cultures in their set order.
     *
     * @return Collection<int, Culture>
     */
    public static function published(): Collection
    {
        return static::query()->where('is_published', true)->orderBy('sort_order')->orderBy('id')->get();
    }

    protected function seoFallbackDescription(): ?string
    {
        return $this->summary ?: ($this->description ? Str::limit(strip_tags($this->description), 160, '') : null);
    }

    protected function seoFallbackUrl(): string
    {
        return route('culture.show', $this->slug);
    }
}
