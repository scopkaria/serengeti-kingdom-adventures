<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasStandardMediaConversions;
use Database\Factories\MountainRouteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Translatable\HasTranslations;

/**
 * A climbing route on a mountain, with its own page (/mountains/{mountain}/{route}):
 * facts, the camps along the way, the trail line for the map, a day-by-day plan and,
 * optionally, the tour package that climbs it.
 */
class MountainRoute extends Model implements HasMedia
{
    /** @use HasFactory<MountainRouteFactory> */
    use HasFactory, HasSeo, HasStandardMediaConversions, HasTranslations, InteractsWithMedia {
        HasStandardMediaConversions::registerMediaConversions insteadof InteractsWithMedia;
    }

    /** Difficulty keys, easiest first; the position is the level shown on the meter. */
    public const DIFFICULTIES = ['moderate', 'challenging', 'demanding', 'strenuous'];

    public const TRAFFIC = ['quiet', 'moderate', 'busy'];

    public const ACCOMMODATION = ['camping', 'huts'];

    /** Waypoint kinds, used for the map symbols. */
    public const WAYPOINT_KINDS = ['gate', 'camp', 'hut', 'landmark', 'summit'];

    /**
     * One colour per route on a mountain's overview map and its heights table (in route
     * order, repeating), chosen to stay distinct on the topographic map tiles.
     *
     * @var array<int, string>
     */
    public const MAP_COLOURS = ['#e8590c', '#1c7ed6', '#2b8a3e', '#c2255c', '#087f5b', '#5f3dc4', '#495057', '#a61e4d'];

    /**
     * Fields stored per language (en, fr, de, es).
     *
     * @var array<int, string>
     */
    public array $translatable = [
        'name', 'nickname', 'tagline', 'summary', 'description', 'start_point', 'end_point', 'best_for',
        'highlights', 'considerations', 'itinerary', 'faqs', 'meta_title', 'meta_description', 'focus_keyphrase',
    ];

    protected $fillable = [
        'mountain_id', 'tour_id', 'name', 'slug', 'nickname', 'tagline', 'summary', 'description',
        'min_days', 'max_days', 'distance_km', 'summit_m', 'difficulty', 'traffic', 'accommodation',
        'start_point', 'end_point', 'best_for', 'highlights', 'considerations', 'waypoints', 'track',
        'itinerary', 'faqs', 'is_published', 'sort_order',
        'meta_title', 'meta_description', 'focus_keyphrase', 'og_image', 'canonical_url', 'noindex',
    ];

    protected function casts(): array
    {
        return [
            'min_days' => 'integer',
            'max_days' => 'integer',
            'distance_km' => 'integer',
            'summit_m' => 'integer',
            'waypoints' => 'array',
            'track' => 'array',
            'is_published' => 'boolean',
            'noindex' => 'boolean',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('hero')->singleFile();
        $this->addMediaCollection('gallery');
        $this->addMediaCollection('og_image')->singleFile();
    }

    public function mountain(): BelongsTo
    {
        return $this->belongsTo(Mountain::class);
    }

    /** The tour package that climbs this route, if we sell one. */
    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    public function publishedTour(): ?Tour
    {
        return $this->tour?->is_published ? $this->tour : null;
    }

    /**
     * "6–7 days", "8 days" or null.
     */
    public function daysLabel(): ?string
    {
        if (! $this->min_days) {
            return null;
        }

        return $this->max_days && $this->max_days !== $this->min_days
            ? __(':from–:to days', ['from' => $this->min_days, 'to' => $this->max_days])
            : trans_choice('{1} :count day|[2,*] :count days', $this->min_days, ['count' => $this->min_days]);
    }

    /** 1 (moderate) to 4 (strenuous), for the difficulty meter. */
    public function difficultyLevel(): int
    {
        $index = array_search($this->difficulty, static::DIFFICULTIES, true);

        return $index === false ? 0 : $index + 1;
    }

    public function difficultyLabel(): ?string
    {
        return match ($this->difficulty) {
            'moderate' => __('Moderate'),
            'challenging' => __('Challenging'),
            'demanding' => __('Demanding'),
            'strenuous' => __('Strenuous'),
            default => null,
        };
    }

    public function trafficLabel(): ?string
    {
        return match ($this->traffic) {
            'quiet' => __('Quiet'),
            'moderate' => __('Moderate traffic'),
            'busy' => __('Busy'),
            default => null,
        };
    }

    public function accommodationLabel(): ?string
    {
        return match ($this->accommodation) {
            'camping' => __('Camping'),
            'huts' => __('Mountain huts'),
            default => null,
        };
    }

    /**
     * The day-by-day plan: this route's own, or the linked tour package's when the route
     * has none (so the plan is only written once).
     *
     * @return array<int, array<string, mixed>>
     */
    public function dayByDay(): array
    {
        $own = $this->itinerary;

        if (is_array($own) && $own !== []) {
            return $own;
        }

        $fromTour = $this->publishedTour()?->itinerary;

        return is_array($fromTour) ? $fromTour : [];
    }

    /**
     * Waypoints that have a position, for the map.
     *
     * @return array<int, array{name: string, altitude: ?int, lat: float, lng: float, kind: string}>
     */
    public function mapWaypoints(): array
    {
        return collect($this->waypoints ?? [])
            ->filter(fn (array $point) => filled($point['lat'] ?? null) && filled($point['lng'] ?? null))
            ->map(fn (array $point) => [
                'name' => (string) ($point['name'] ?? ''),
                'altitude' => filled($point['altitude'] ?? null) ? (int) $point['altitude'] : null,
                'lat' => (float) $point['lat'],
                'lng' => (float) $point['lng'],
                'kind' => in_array($point['kind'] ?? null, static::WAYPOINT_KINDS, true) ? $point['kind'] : 'camp',
            ])
            ->values()
            ->all();
    }

    /**
     * Waypoints with an altitude, in walking order, for the altitude profile.
     *
     * @return array<int, array{name: string, altitude: int, kind: string}>
     */
    public function altitudeProfile(): array
    {
        return collect($this->waypoints ?? [])
            ->filter(fn (array $point) => filled($point['altitude'] ?? null))
            ->map(fn (array $point) => [
                'name' => (string) ($point['name'] ?? ''),
                'altitude' => (int) $point['altitude'],
                'kind' => (string) ($point['kind'] ?? 'camp'),
            ])
            ->values()
            ->all();
    }

    /**
     * Every gate, camp, hut and high point with a known height on the given routes, once
     * each (a camp shared by several routes is listed with all of them), highest first.
     *
     * @param  iterable<int, MountainRoute>  $routes
     * @return array<int, array{name: string, altitude: int, kind: string, routes: array<int, int>}> "routes" holds positions in $routes
     */
    public static function heightsOnTheMountain(iterable $routes): array
    {
        $points = [];

        foreach (array_values(is_array($routes) ? $routes : iterator_to_array($routes)) as $position => $route) {
            foreach ($route->altitudeProfile() as $point) {
                $key = mb_strtolower(trim($point['name']));
                $points[$key] ??= ['name' => $point['name'], 'altitude' => $point['altitude'], 'kind' => $point['kind'], 'routes' => []];

                if (! in_array($position, $points[$key]['routes'], true)) {
                    $points[$key]['routes'][] = $position;
                }
            }
        }

        return collect($points)
            ->sortByDesc('altitude')
            ->values()
            ->all();
    }

    public function hasMap(): bool
    {
        return $this->mapWaypoints() !== [] || filled($this->track['ascent'] ?? null);
    }

    protected function seoFallbackTitle(): string
    {
        return $this->name.' | '.$this->mountain?->name;
    }

    protected function seoFallbackDescription(): ?string
    {
        return $this->summary ?: ($this->description ? Str::limit(strip_tags($this->description), 160, '') : null);
    }

    protected function seoFallbackUrl(): string
    {
        return route('mountains.routes.show', [$this->mountain?->slug, $this->slug]);
    }
}
