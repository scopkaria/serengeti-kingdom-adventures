<?php

namespace App\Support;

use App\Filament\Pages\ManageAccommodationPage;
use App\Filament\Pages\ManageBlogPage;
use App\Filament\Pages\ManageDestinationsPage;
use App\Filament\Pages\ManageHomepage;
use App\Filament\Pages\ManageToursPages;
use App\Filament\Pages\SeoPages;
use App\Filament\Resources\Accommodations\AccommodationResource;
use App\Filament\Resources\BlogPosts\BlogPostResource;
use App\Filament\Resources\Destinations\DestinationResource;
use App\Filament\Resources\MountainRoutes\MountainRouteResource;
use App\Filament\Resources\Mountains\MountainResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Tours\TourResource;
use App\Models\Accommodation;
use App\Models\BlogPost;
use App\Models\Destination;
use App\Models\Mountain;
use App\Models\MountainRoute;
use App\Models\Page;
use App\Models\SeoReport;
use App\Models\Tour;
use App\Support\Seo\SeoTarget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * The admin toolbar on the public site (Dashboard, "Edit ..." and the page's SEO scores).
 *
 * Public pages are stored by the LiteSpeed page cache, so the toolbar is never part of
 * the page HTML: the page only carries a small, harmless "context" (the route name and the
 * ids of the records it shows), and resources/js/admin-bar.js asks /admin-bar for the
 * toolbar, which is rendered fresh and only for a signed-in admin. The links are read
 * from the resolved route, never guessed from the URL, so they are always right or absent.
 */
class AdminBar
{
    /**
     * Route parameters that hold a record the toolbar can link to, by parameter name.
     *
     * @var array<string, class-string<Model>>
     */
    public const BINDINGS = [
        'tour' => Tour::class,
        'destination' => Destination::class,
        'accommodation' => Accommodation::class,
        'blogPost' => BlogPost::class,
        'page' => Page::class,
        'mountain' => Mountain::class,
        'route' => MountainRoute::class,
    ];

    /**
     * The context of the current page, as embedded in the page for admin-bar.js.
     *
     * @return array{route: string, locale: string, params: array<string, int>}|null
     */
    public static function context(Request $request): ?array
    {
        $route = $request->route();

        if (! $route?->getName()) {
            return null;
        }

        $params = [];

        foreach (static::BINDINGS as $name => $class) {
            $value = $route->parameter($name);

            if ($value instanceof $class) {
                $params[$name] = $value->getKey();
            }
        }

        return ['route' => $route->getName(), 'locale' => app()->getLocale(), 'params' => $params];
    }

    /**
     * Turns a context sent back by the browser into the route name and the records it
     * names. Anything unknown is dropped, so a tampered context can only lose links.
     *
     * @param  array<string, mixed>  $context
     * @return array{0: string, 1: array<string, Model>}
     */
    public static function resolve(array $context): array
    {
        $models = [];

        foreach ((array) ($context['params'] ?? []) as $name => $id) {
            if (isset(static::BINDINGS[$name]) && is_numeric($id)) {
                $model = static::BINDINGS[$name]::query()->find((int) $id);

                if ($model) {
                    $models[$name] = $model;
                }
            }
        }

        return [(string) ($context['route'] ?? ''), $models];
    }

    /**
     * @param  array<string, Model>  $models
     * @return array{label: string, url: string}|null
     */
    public static function editLink(string $routeName, array $models): ?array
    {
        return match ($routeName) {
            'home' => ['label' => 'Edit Homepage', 'url' => ManageHomepage::getUrl()],
            'tours.show', 'trekking.show', 'zanzibar.show' => static::recordLink($models['tour'] ?? null, TourResource::class, 'Tour'),
            'destinations.show' => static::recordLink($models['destination'] ?? null, DestinationResource::class, 'Destination'),
            'accommodation.show' => static::recordLink($models['accommodation'] ?? null, AccommodationResource::class, 'Accommodation'),
            'blog.show' => static::recordLink($models['blogPost'] ?? null, BlogPostResource::class, 'Blog Post'),
            'pages.show' => static::recordLink($models['page'] ?? null, PageResource::class, 'Page'),
            'mountains.show' => static::recordLink($models['mountain'] ?? null, MountainResource::class, 'Mountain'),
            'mountains.routes.show' => static::recordLink($models['route'] ?? null, MountainRouteResource::class, 'Route'),
            'tours.index', 'trekking.index', 'zanzibar.index' => ['label' => 'Edit Page', 'url' => ManageToursPages::getUrl()],
            'destinations.index' => ['label' => 'Edit Page', 'url' => ManageDestinationsPage::getUrl()],
            'accommodation.index' => ['label' => 'Edit Page', 'url' => ManageAccommodationPage::getUrl()],
            'blog.index' => ['label' => 'Edit Page', 'url' => ManageBlogPage::getUrl()],
            'mountains.index' => ['label' => 'Edit Page SEO', 'url' => SeoPages::getUrl(['key' => 'mountains'])],
            'plan-safari' => ['label' => 'Edit Page SEO', 'url' => SeoPages::getUrl(['key' => 'plan_safari'])],
            default => null,
        };
    }

    /**
     * A second link to the list of records behind a listing page.
     *
     * @return array{label: string, url: string}|null
     */
    public static function manageLink(string $routeName): ?array
    {
        return match ($routeName) {
            'tours.index', 'trekking.index', 'zanzibar.index' => ['label' => 'Manage Tours', 'url' => TourResource::getUrl()],
            'destinations.index' => ['label' => 'Manage Destinations', 'url' => DestinationResource::getUrl()],
            'accommodation.index' => ['label' => 'Manage Accommodation', 'url' => AccommodationResource::getUrl()],
            'blog.index' => ['label' => 'Manage Blog Posts', 'url' => BlogPostResource::getUrl()],
            'mountains.index' => ['label' => 'Manage Mountains', 'url' => MountainResource::getUrl()],
            default => null,
        };
    }

    /**
     * The saved SEO analysis of the page being viewed, in its language.
     *
     * @param  array<string, Model>  $models
     */
    public static function seoReport(string $routeName, array $models, string $locale): ?SeoReport
    {
        $target = SeoTarget::fromRoute($routeName, $models);

        return $target ? SeoReport::query()->where('page_key', $target->key)->where('locale', $locale)->first() : null;
    }

    /**
     * @return array{label: string, url: string}|null
     */
    protected static function recordLink(?Model $record, string $resourceClass, string $label): ?array
    {
        if (! $record) {
            return null;
        }

        return ['label' => "Edit {$label}", 'url' => $resourceClass::getUrl('edit', ['record' => $record])];
    }
}
