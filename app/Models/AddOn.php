<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasStandardMediaConversions;
use Database\Factories\AddOnFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
use Spatie\Translatable\HasTranslations;

/**
 * An extra that can be added to any package (a hot air balloon safari, a town tour and so
 * on) at a price per person, with its own page (/add-ons/{slug}). Bike rides are add-ons too
 * but have their own section (App\Models\BikeRide, /cycling).
 */
class AddOn extends Model implements HasMedia
{
    /** @use HasFactory<AddOnFactory> */
    use HasFactory, HasSeo, HasSlug, HasStandardMediaConversions, HasTranslations, InteractsWithMedia {
        HasStandardMediaConversions::registerMediaConversions insteadof InteractsWithMedia;
    }

    /**
     * Fields stored per language (en, fr, de, es).
     *
     * @var array<int, string>
     */
    public array $translatable = ['name', 'tagline', 'summary', 'description', 'key_facts', 'inclusions', 'faqs', 'meta_title', 'meta_description', 'focus_keyphrase'];

    protected $fillable = [
        'name', 'slug', 'tagline', 'summary', 'description', 'key_facts', 'inclusions', 'faqs',
        'price_from', 'price_to', 'is_new', 'is_published', 'sort_order',
        'meta_title', 'meta_description', 'focus_keyphrase', 'og_image', 'canonical_url', 'noindex',
    ];

    protected function casts(): array
    {
        return [
            'price_from' => 'decimal:2',
            'price_to' => 'decimal:2',
            'is_new' => 'boolean',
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

    /**
     * The published add-ons in their set order.
     *
     * @return Collection<int, AddOn>
     */
    public static function published(): Collection
    {
        return static::query()->where('is_published', true)->orderBy('sort_order')->orderBy('id')->get();
    }

    /**
     * Whether the add-on has a price to add to an estimate.
     */
    public function hasPrice(): bool
    {
        return (float) $this->price_from > 0;
    }

    /**
     * The price per person as shown to visitors ("$750 to $2,000", "$120"), or null when it
     * is given on request.
     */
    public function priceLabel(): ?string
    {
        if (! $this->hasPrice()) {
            return null;
        }

        $from = '$'.number_format((float) $this->price_from);

        return (float) $this->price_to > (float) $this->price_from
            ? __(':from to :to', ['from' => $from, 'to' => '$'.number_format((float) $this->price_to)])
            : $from;
    }

    protected function seoFallbackDescription(): ?string
    {
        return $this->summary ?: ($this->description ? Str::limit(strip_tags($this->description), 160, '') : null);
    }

    protected function seoFallbackUrl(): string
    {
        return route('add-ons.show', $this->slug);
    }
}
