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

class Tour extends Model implements HasMedia
{
    use HasFactory, HasSeo, HasSlug, HasStandardMediaConversions, HasTranslations, InteractsWithMedia {
        HasStandardMediaConversions::registerMediaConversions insteadof InteractsWithMedia;
    }

    /**
     * Fields stored per language (en, fr, de, es).
     *
     * @var array<int, string>
     */
    public array $translatable = ['name', 'overview', 'itinerary', 'inclusions', 'exclusions', 'fitness_requirements', 'what_to_bring', 'meta_title', 'meta_description', 'focus_keyphrase'];

    protected $fillable = [
        'name', 'slug', 'type', 'duration_days', 'max_altitude', 'price_from', 'price_to', 'currency',
        'overview', 'itinerary', 'inclusions', 'exclusions', 'fitness_requirements', 'what_to_bring',
        'is_featured', 'is_new', 'video_url', 'ride', 'is_published', 'legacy_wp_id',
        'meta_title', 'meta_description', 'focus_keyphrase', 'og_image', 'canonical_url', 'noindex',
    ];

    protected $casts = [
        'price_from' => 'decimal:2',
        'price_to' => 'decimal:2',
        'is_featured' => 'boolean',
        'is_new' => 'boolean',
        'ride' => 'array',
        'is_published' => 'boolean',
        'noindex' => 'boolean',
    ];

    /**
     * Packages only: bike rides share this table (type "cycling") but are add-ons, kept
     * out of every package list by this scope and handled by App\Models\BikeRide.
     */
    protected static function booted(): void
    {
        if (static::class === self::class) {
            static::addGlobalScope('packages', fn ($query) => $query->where($query->qualifyColumn('type'), '!=', BikeRide::TYPE));
        }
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
        $this->addMediaCollection('video')->singleFile();
        $this->addMediaCollection('route_map')->singleFile();
        $this->addMediaCollection('og_image')->singleFile();
    }

    /**
     * The embeddable player address for the tour's video link (an Instagram post or reel,
     * or a YouTube video), or null when there is no link or it is not one of those.
     */
    public function videoEmbedUrl(): ?string
    {
        $url = trim((string) $this->video_url);

        if (preg_match('~instagram\.com/(?:[\w.]+/)?(p|reel|tv)/([\w-]+)~i', $url, $match)) {
            return "https://www.instagram.com/{$match[1]}/{$match[2]}/embed/";
        }

        if (preg_match('~(?:youtube\.com/(?:watch\?v=|shorts/|embed/)|youtu\.be/)([\w-]{11})~i', $url, $match)) {
            return "https://www.youtube-nocookie.com/embed/{$match[1]}";
        }

        return null;
    }

    /**
     * Cycling difficulty => label (translated when shown).
     *
     * @var array<string, string>
     */
    public const RIDE_DIFFICULTIES = [
        'easy' => 'Easy',
        'easy-moderate' => 'Easy to moderate',
        'moderate' => 'Moderate',
        'challenging' => 'Challenging',
    ];

    public function rideDifficultyLabel(): ?string
    {
        $label = static::RIDE_DIFFICULTIES[$this->ride['difficulty'] ?? ''] ?? null;

        return $label ? __($label) : null;
    }

    /**
     * Whether this is a bike tour with a mapped cycling route.
     */
    public function hasRide(): bool
    {
        return count($this->rideWaypoints()) >= 2;
    }

    /**
     * The numbered stops of the cycling route that have a position, in riding order.
     *
     * @return array<int, array{name: string, altitude: ?int, lat: float, lng: float, kind: string}>
     */
    public function rideWaypoints(): array
    {
        return collect($this->ride['waypoints'] ?? [])
            ->filter(fn ($point) => is_array($point) && filled($point['lat'] ?? null) && filled($point['lng'] ?? null))
            ->map(fn (array $point) => [
                'name' => (string) ($point['name'] ?? ''),
                'altitude' => filled($point['altitude'] ?? null) ? (int) $point['altitude'] : null,
                'lat' => (float) $point['lat'],
                'lng' => (float) $point['lng'],
                'kind' => in_array($point['kind'] ?? null, MountainRoute::WAYPOINT_KINDS, true) ? $point['kind'] : 'landmark',
            ])
            ->values()
            ->all();
    }

    /**
     * The cycling route in the shape the route map draws (out solid, return dashed).
     *
     * @return array{name: string, url: string, track: array{ascent: array<int, mixed>, descent: array<int, mixed>}, waypoints: array<int, array<string, mixed>>}
     */
    public function rideMapRoute(): array
    {
        return [
            'name' => (string) $this->name,
            'url' => $this->seoCanonicalUrl(),
            'track' => ['ascent' => $this->ride['track']['ascent'] ?? [], 'descent' => $this->ride['track']['descent'] ?? []],
            'waypoints' => $this->rideWaypoints(),
        ];
    }

    /**
     * Stops with a height, for the elevation profile.
     *
     * @return array<int, array{name: string, altitude: int, kind: string}>
     */
    public function rideProfile(): array
    {
        return collect($this->rideWaypoints())
            ->filter(fn (array $point) => $point['altitude'] !== null)
            ->map(fn (array $point) => ['name' => $point['name'], 'altitude' => $point['altitude'], 'kind' => $point['kind']])
            ->values()
            ->all();
    }

    /**
     * The cycling distance as shown to visitors, e.g. "26.7 km by bike" ("26,7 km" in French).
     */
    public function rideDistanceLabel(): ?string
    {
        $distance = $this->ride['distance_km'] ?? null;

        if (! is_numeric($distance) || (float) $distance <= 0) {
            return null;
        }

        $decimal = app()->getLocale() === 'en' ? '.' : ',';
        $km = rtrim(rtrim(number_format((float) $distance, 1, $decimal, ''), '0'), $decimal);

        return __(':km km by bike', ['km' => $km]);
    }

    /**
     * Riding time as shown to visitors, e.g. "1.5–2 hours" or "6 hours".
     */
    public function rideTimeLabel(): ?string
    {
        $min = $this->ride['hours_min'] ?? null;
        $max = $this->ride['hours_max'] ?? null;

        if (! filled($min)) {
            return null;
        }

        $decimal = app()->getLocale() === 'en' ? '.' : ',';
        $format = fn ($hours) => rtrim(rtrim(number_format((float) $hours, 1, $decimal, ''), '0'), $decimal);

        return filled($max) && (float) $max !== (float) $min
            ? __(':min–:max hours', ['min' => $format($min), 'max' => $format($max)])
            : trans_choice(':count hour|:count hours', (float) $min, ['count' => $format($min)]);
    }

    /**
     * Instagram reels are tall; YouTube videos are widescreen.
     */
    public function videoIsPortrait(): bool
    {
        return str_contains((string) $this->videoEmbedUrl(), 'instagram.com');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(TourCategory::class, 'tour_category_tour');
    }

    public function destinations(): BelongsToMany
    {
        return $this->belongsToMany(Destination::class, 'tour_destination')
            ->withPivot('sort_order', 'transport')
            ->orderByPivot('sort_order');
    }

    /**
     * The tour's destinations in visiting order, as points for the route map. Safaris start
     * in Arusha, so it is added as the starting point when the tour does not list it.
     *
     * @return array<int, array{lat: float, lng: float, name: string, url: string, image: ?string, transport?: string, start?: bool, end?: bool}>
     */
    public function routePoints(): array
    {
        $stops = $this->destinations->filter(fn (Destination $destination) => $destination->is_published && $destination->hasCoordinates());

        if ($stops->isEmpty()) {
            return [];
        }

        $points = $stops
            ->map(fn (Destination $destination) => $destination->mapPoint() + ['transport' => $destination->pivot->transport ?? 'drive'])
            ->values()
            ->all();
        $gateway = Destination::query()->where('slug', 'arusha')->where('is_published', true)->first();

        if (! $gateway?->hasCoordinates()) {
            return $points;
        }

        if ($stops->contains('id', $gateway->id)) {
            $points = array_map(fn (array $point) => $point['url'] === $gateway->mapPoint()['url'] ? $point + ['start' => true] : $point, $points);
        } else {
            array_unshift($points, $gateway->mapPoint() + ['start' => true]);
        }

        // Safaris and treks finish back in Arusha; Zanzibar holidays fly home from the coast.
        if ($this->type !== 'zanzibar' && count($points) > 1 && empty($points[count($points) - 1]['start'])) {
            $points[] = $gateway->mapPoint() + ['end' => true, 'transport' => 'drive'];
        }

        return $points;
    }

    public function testimonials(): HasMany
    {
        return $this->hasMany(Testimonial::class);
    }

    /**
     * The per-person price as shown to visitors, e.g. "$4,850 to $4,995" or "$4,800".
     */
    public function priceLabel(): ?string
    {
        if (! $this->price_from) {
            return null;
        }

        $label = '$'.number_format((float) $this->price_from);

        if ($this->price_to && (float) $this->price_to !== (float) $this->price_from) {
            $label .= ' to $'.number_format((float) $this->price_to);
        }

        return $label;
    }

    protected function seoFallbackDescription(): ?string
    {
        return $this->overview ? Str::limit(strip_tags($this->overview), 160, '') : null;
    }

    protected function seoFallbackUrl(): string
    {
        $routeName = match ($this->type) {
            'trekking' => 'trekking.show',
            'zanzibar' => 'zanzibar.show',
            BikeRide::TYPE => 'cycling.show',
            default => 'tours.show',
        };

        return route($routeName, $this->slug);
    }
}
