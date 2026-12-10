<?php

namespace App\Support\Seo;

use App\Filament\Pages\SeoPages;
use App\Filament\Resources\Accommodations\AccommodationResource;
use App\Filament\Resources\AddOns\AddOnResource;
use App\Filament\Resources\BikeRides\BikeRideResource;
use App\Filament\Resources\BlogPosts\BlogPostResource;
use App\Filament\Resources\Cultures\CultureResource;
use App\Filament\Resources\Destinations\DestinationResource;
use App\Filament\Resources\MountainRoutes\MountainRouteResource;
use App\Filament\Resources\Mountains\MountainResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Tours\TourResource;
use App\Models\Accommodation;
use App\Models\AddOn;
use App\Models\BikeRide;
use App\Models\BlogPost;
use App\Models\Culture;
use App\Models\Destination;
use App\Models\Mountain;
use App\Models\MountainRoute;
use App\Models\Page;
use App\Models\Tour;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;

/**
 * One public page the SEO system knows about: a record (tour, destination, blog post…)
 * or one of the static pages in StaticPages. Its key ("tour:12", "home") identifies its
 * saved analyses.
 */
final class SeoTarget
{
    /**
     * Records that have their own public page, with the type label and admin resource.
     *
     * @var array<class-string<Model>, array{type: string, label: string, resource: class-string}>
     */
    public const MODELS = [
        Tour::class => ['type' => 'tour', 'label' => 'Tour', 'resource' => TourResource::class],
        BikeRide::class => ['type' => 'bike_ride', 'label' => 'Bike Ride', 'resource' => BikeRideResource::class],
        AddOn::class => ['type' => 'add_on', 'label' => 'Add-on', 'resource' => AddOnResource::class],
        Culture::class => ['type' => 'culture', 'label' => 'Culture', 'resource' => CultureResource::class],
        Destination::class => ['type' => 'destination', 'label' => 'Destination', 'resource' => DestinationResource::class],
        Accommodation::class => ['type' => 'accommodation', 'label' => 'Accommodation', 'resource' => AccommodationResource::class],
        BlogPost::class => ['type' => 'blog_post', 'label' => 'Blog Post', 'resource' => BlogPostResource::class],
        Page::class => ['type' => 'page', 'label' => 'Page', 'resource' => PageResource::class],
        Mountain::class => ['type' => 'mountain', 'label' => 'Mountain', 'resource' => MountainResource::class],
        MountainRoute::class => ['type' => 'mountain_route', 'label' => 'Mountain Route', 'resource' => MountainRouteResource::class],
    ];

    private function __construct(
        public readonly string $key,
        public readonly string $type,
        public readonly ?Model $model = null,
    ) {}

    public static function forModel(Model $model): self
    {
        return new self(self::MODELS[$model::class]['type'].':'.$model->getKey(), self::MODELS[$model::class]['type'], $model);
    }

    public static function forStatic(string $key): self
    {
        return new self($key, 'static');
    }

    public static function fromKey(string $key): ?self
    {
        if (StaticPages::exists($key)) {
            return self::forStatic($key);
        }

        [$type, $id] = array_pad(explode(':', $key, 2), 2, null);

        foreach (self::MODELS as $class => $details) {
            if ($details['type'] === $type && is_numeric($id) && ($model = $class::query()->find((int) $id))) {
                return self::forModel($model);
            }
        }

        return null;
    }

    /**
     * The page a public route shows.
     *
     * @param  array<string, Model>  $models  route parameters
     */
    public static function fromRoute(string $routeName, array $models): ?self
    {
        if ($key = StaticPages::keyForRoute($routeName)) {
            return self::forStatic($key);
        }

        $model = match ($routeName) {
            'tours.show', 'trekking.show', 'zanzibar.show' => $models['tour'] ?? null,
            'cycling.show' => $models['bikeRide'] ?? null,
            'add-ons.show' => $models['addOn'] ?? null,
            'culture.show' => $models['culture'] ?? null,
            'destinations.show' => $models['destination'] ?? null,
            'accommodation.show' => $models['accommodation'] ?? null,
            'blog.show' => $models['blogPost'] ?? null,
            'pages.show' => $models['page'] ?? null,
            'mountains.show' => $models['mountain'] ?? null,
            'mountains.routes.show' => $models['route'] ?? null,
            default => null,
        };

        return $model && isset(self::MODELS[$model::class]) ? self::forModel($model) : null;
    }

    /**
     * Every page that can be analysed: the static pages, then every published record.
     *
     * @return Collection<int, self>
     */
    public static function all(): Collection
    {
        $targets = collect(array_keys(StaticPages::PAGES))->map(fn (string $key) => self::forStatic($key));

        foreach (array_keys(self::MODELS) as $class) {
            $class::query()->orderBy('id')->each(function (Model $model) use ($targets) {
                $target = static::forModel($model);

                if ($target->isPublished()) {
                    $targets->push($target);
                }
            });
        }

        return $targets;
    }

    public function isStatic(): bool
    {
        return $this->model === null;
    }

    /**
     * Only pages visitors can open are analysed.
     */
    public function isPublished(): bool
    {
        if ($this->isStatic()) {
            return true;
        }

        if (! ($this->model->is_published ?? true)) {
            return false;
        }

        if ($this->model instanceof MountainRoute) {
            return (bool) $this->model->mountain?->is_published;
        }

        return true;
    }

    public function label(): string
    {
        if ($this->isStatic()) {
            return StaticPages::PAGES[$this->key]['label'];
        }

        return (string) ($this->model->name ?? $this->model->title ?? $this->key);
    }

    public function typeLabel(): string
    {
        return $this->isStatic() ? 'Main page' : self::MODELS[$this->model::class]['label'];
    }

    /**
     * The public address of the page in a language.
     */
    public function url(string $locale): string
    {
        $previous = URL::getDefaultParameters();
        URL::defaults(['locale' => $locale]);

        try {
            return $this->isStatic()
                ? route(StaticPages::PAGES[$this->key]['route'])
                : $this->model->seoPageUrl();
        } finally {
            URL::defaults(['locale' => $previous['locale'] ?? $locale]);
        }
    }

    public function focusKeyphrase(string $locale): ?string
    {
        return $this->isStatic()
            ? StaticPages::focusKeyphrase($this->key, $locale)
            : $this->model->focusKeyphrase($locale);
    }

    /**
     * Where an admin edits this page's SEO.
     */
    public function editUrl(): string
    {
        if ($this->isStatic()) {
            return SeoPages::getUrl(['key' => $this->key]);
        }

        return self::MODELS[$this->model::class]['resource']::getUrl('edit', ['record' => $this->model]);
    }

    /**
     * @return array{subject_type: class-string|null, subject_id: int|null}
     */
    public function subjectColumns(): array
    {
        return [
            'subject_type' => $this->model ? $this->model->getMorphClass() : null,
            'subject_id' => $this->model?->getKey(),
        ];
    }
}
