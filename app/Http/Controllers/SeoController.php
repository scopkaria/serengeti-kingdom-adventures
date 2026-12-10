<?php

namespace App\Http\Controllers;

use App\Models\Accommodation;
use App\Models\AddOn;
use App\Models\BikeRide;
use App\Models\BlogPost;
use App\Models\Culture;
use App\Models\Destination;
use App\Models\Mountain;
use App\Models\Page;
use App\Models\Tour;
use App\Support\Locales;
use App\Support\Seo\StaticPages;
use DateTimeInterface;
use Illuminate\Http\Response;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $sitemap = Sitemap::create();

        // Every page is listed once per language, each entry naming its alternates
        // (hreflang) so search engines pair the translations.
        $add = function (string $routeName, array $parameters = [], float $priority = 0.5, ?DateTimeInterface $updatedAt = null) use ($sitemap): void {
            $locales = array_keys(Locales::all());

            foreach ($locales as $locale) {
                $url = Url::create(route($routeName, $parameters + ['locale' => $locale]))->setPriority($priority);

                if ($updatedAt) {
                    $url->setLastModificationDate($updatedAt);
                }

                foreach ($locales as $alternate) {
                    $url->addAlternate(route($routeName, $parameters + ['locale' => $alternate]), $alternate);
                }

                $sitemap->add($url);
            }
        };

        // Main pages, unless hidden from search engines in Main Pages SEO.
        $staticPriorities = ['home' => 1.0, 'plan_safari' => 0.9, 'destinations' => 0.8, 'tours_safari' => 0.8, 'tours_trekking' => 0.8, 'tours_zanzibar' => 0.8, 'mountains' => 0.8, 'cycling' => 0.7, 'add_ons' => 0.6, 'culture' => 0.7, 'accommodation' => 0.7, 'blog' => 0.6, 'packing_list' => 0.7, 'resources' => 0.5];

        foreach ($staticPriorities as $key => $priority) {
            if (! StaticPages::isNoindex($key)) {
                $add(StaticPages::PAGES[$key]['route'], priority: $priority);
            }
        }

        Destination::query()->where('is_published', true)->where('noindex', false)->each(
            fn (Destination $destination) => $add('destinations.show', ['destination' => $destination->slug], 0.7, $destination->updated_at)
        );

        Mountain::query()->where('is_published', true)->with('publishedRoutes')->each(function (Mountain $mountain) use ($add) {
            if (! $mountain->noindex) {
                $add('mountains.show', ['mountain' => $mountain->slug], 0.8, $mountain->updated_at);
            }

            foreach ($mountain->publishedRoutes->where('noindex', false) as $route) {
                $add('mountains.routes.show', ['mountain' => $mountain->slug, 'route' => $route->slug], 0.8, $route->updated_at);
            }
        });

        Tour::query()->where('is_published', true)->where('noindex', false)->each(function (Tour $tour) use ($add) {
            $routeName = match ($tour->type) {
                'trekking' => 'trekking.show',
                'zanzibar' => 'zanzibar.show',
                default => 'tours.show',
            };

            $add($routeName, ['tour' => $tour->slug], 0.8, $tour->updated_at);
        });

        BikeRide::query()->where('is_published', true)->where('noindex', false)->each(
            fn (BikeRide $ride) => $add('cycling.show', ['bikeRide' => $ride->slug], 0.6, $ride->updated_at)
        );

        AddOn::query()->where('is_published', true)->where('noindex', false)->each(
            fn (AddOn $addOn) => $add('add-ons.show', ['addOn' => $addOn->slug], 0.5, $addOn->updated_at)
        );

        Culture::query()->where('is_published', true)->where('noindex', false)->each(
            fn (Culture $culture) => $add('culture.show', ['culture' => $culture->slug], 0.6, $culture->updated_at)
        );

        Accommodation::query()->where('is_published', true)->where('noindex', false)->each(
            fn (Accommodation $accommodation) => $add('accommodation.show', ['accommodation' => $accommodation->slug], 0.6, $accommodation->updated_at)
        );

        BlogPost::query()->where('is_published', true)->where('noindex', false)->each(
            fn (BlogPost $post) => $add('blog.show', ['blogPost' => $post->slug], 0.5, $post->updated_at)
        );

        Page::query()->where('is_published', true)->where('noindex', false)->each(
            fn (Page $page) => $add('pages.show', ['page' => $page->slug], 0.5, $page->updated_at)
        );

        // The stylesheet line goes straight after the XML declaration, which the package renders first.
        $stylesheet = '<?xml-stylesheet type="text/xsl" href="'.e(route('sitemap.stylesheet')).'"?>';
        $xml = preg_replace('/^(<\?xml[^>]*\?>\n?)/', '$1'.$stylesheet."\n", $sitemap->render(), 1);

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }

    /**
     * The XSL stylesheet that turns sitemap.xml into a readable, branded page in browsers
     * (search engines ignore it). Served via a route because the live docroot is a copy of public/.
     */
    public function sitemapStylesheet(): Response
    {
        return response()->view('seo.sitemap-xsl')->header('Content-Type', 'text/xsl; charset=UTF-8');
    }

    public function robots(): Response
    {
        $content = "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /*/wishlist\n\nSitemap: ".route('sitemap')."\n";

        return response($content, 200)->header('Content-Type', 'text/plain');
    }
}
