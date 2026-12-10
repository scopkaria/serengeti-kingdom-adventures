<?php

namespace App\Support\Seo;

use App\Filament\Pages\ManageAccommodationPage;
use App\Filament\Pages\ManageBlogPage;
use App\Filament\Pages\ManageCyclingPage;
use App\Filament\Pages\ManageDestinationsPage;
use App\Filament\Pages\ManageExperiencePages;
use App\Filament\Pages\ManageHomepage;
use App\Filament\Pages\ManageToursPages;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * The public pages that are not a database record (homepage, listing pages, Mountains,
 * Plan Your Safari). Their SEO lives in settings under the page key:
 * "{key}_seo_title", "{key}_seo_description" and "{key}_seo_focus" (per language),
 * "{key}_seo_noindex", and a share image in the branding setting's "{key}_og" collection.
 */
class StaticPages
{
    /**
     * @var array<string, array{label: string, route: string}>
     */
    public const PAGES = [
        'home' => ['label' => 'Homepage', 'route' => 'home'],
        'tours_safari' => ['label' => 'Safari Tours', 'route' => 'tours.index'],
        'tours_trekking' => ['label' => 'Kilimanjaro Trekking', 'route' => 'trekking.index'],
        'tours_zanzibar' => ['label' => 'Zanzibar Holidays', 'route' => 'zanzibar.index'],
        'destinations' => ['label' => 'Destinations', 'route' => 'destinations.index'],
        'accommodation' => ['label' => 'Accommodation', 'route' => 'accommodation.index'],
        'blog' => ['label' => 'Blog', 'route' => 'blog.index'],
        'mountains' => ['label' => 'Mountains', 'route' => 'mountains.index'],
        'cycling' => ['label' => 'Cycling', 'route' => 'cycling.index'],
        'add_ons' => ['label' => 'Add-ons', 'route' => 'add-ons.index'],
        'culture' => ['label' => 'Cultures of Tanzania', 'route' => 'culture.index'],
        'packing_list' => ['label' => 'Kilimanjaro Packing List', 'route' => 'packing-list'],
        'resources' => ['label' => 'Resources & Media Kit', 'route' => 'resources.index'],
        'plan_safari' => ['label' => 'Plan Your Safari', 'route' => 'plan-safari'],
    ];

    /**
     * The site-wide share image used when a page has none of its own.
     */
    public const DEFAULT_OG_COLLECTION = 'default_og';

    /**
     * Default English SEO copy for each page.
     *
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        return [
            'home_seo_title' => ManageHomepage::defaults()['home_seo_title'],
            'home_seo_description' => ManageHomepage::defaults()['home_seo_description'],
            'mountains_seo_title' => 'Mountains of Tanzania: Climbing Guides, Routes & Maps',
            'mountains_seo_description' => 'Climb Tanzania\'s mountains: Kilimanjaro, Mount Meru, Ol Doinyo Lengai and Mount Hanang. Compare heights, days and difficulty, and explore every route with maps.',
            'cycling_seo_title' => ManageCyclingPage::defaults()['cycling_seo_title'],
            'cycling_seo_description' => ManageCyclingPage::defaults()['cycling_seo_description'],
            'packing_list_seo_title' => 'Kilimanjaro Packing List 2026: Complete Gear Guide + Free PDF',
            'packing_list_seo_description' => 'Everything to pack for Kilimanjaro, Mount Meru, Ol Doinyo Lengai and Mount Hanang, explained item by item by our mountain team: layers, boots, sleeping bag, summit-night kit and gear hire in Arusha. Free printable PDF.',
            'resources_seo_title' => 'Media Kit & Resources: Logos, Photos & Videos',
            'resources_seo_description' => 'Download the Serengeti Kingdom Adventures logo in every version, plus safari photos, videos and brochures for travel partners and press. Free when you subscribe.',
            'plan_safari_seo_title' => 'Plan Your Tanzania Safari | Tailor-Made Trip Request',
            'plan_safari_seo_description' => 'Tell us about your dream Tanzania safari, Kilimanjaro climb or Zanzibar holiday and our local team will design a private, tailor-made itinerary for you.',
        ]
            + array_intersect_key(ManageToursPages::defaults(), array_flip(['tours_safari_seo_title', 'tours_safari_seo_description', 'tours_trekking_seo_title', 'tours_trekking_seo_description', 'tours_zanzibar_seo_title', 'tours_zanzibar_seo_description']))
            + array_intersect_key(ManageDestinationsPage::defaults(), array_flip(['destinations_seo_title', 'destinations_seo_description']))
            + array_intersect_key(ManageAccommodationPage::defaults(), array_flip(['accommodation_seo_title', 'accommodation_seo_description']))
            + array_intersect_key(ManageBlogPage::defaults(), array_flip(['blog_seo_title', 'blog_seo_description']))
            + array_intersect_key(ManageExperiencePages::defaults(), array_flip(['culture_seo_title', 'culture_seo_description', 'add_ons_seo_title', 'add_ons_seo_description']));
    }

    public static function exists(string $key): bool
    {
        return isset(static::PAGES[$key]);
    }

    public static function keyForRoute(?string $routeName): ?string
    {
        foreach (static::PAGES as $key => $page) {
            if ($page['route'] === $routeName) {
                return $key;
            }
        }

        return null;
    }

    public static function title(string $key): string
    {
        return (string) Setting::copy("{$key}_seo_title", static::defaults()["{$key}_seo_title"] ?? static::PAGES[$key]['label']);
    }

    public static function description(string $key): ?string
    {
        return Setting::copy("{$key}_seo_description", static::defaults()["{$key}_seo_description"] ?? null);
    }

    /**
     * The focus keyphrase in one language only: an English phrase can never be found in
     * the French text, so other languages never fall back to it.
     */
    public static function focusKeyphrase(string $key, string $locale): ?string
    {
        $value = Setting::get(Setting::localeKey("{$key}_seo_focus", $locale));

        return filled($value) ? trim((string) $value) : null;
    }

    public static function isNoindex(string $key): bool
    {
        return (bool) Setting::get("{$key}_seo_noindex", false);
    }

    /**
     * The uploaded share image of a page (1200×630), or null.
     */
    public static function ogImageUrl(string $key): ?string
    {
        return static::ogImages()["{$key}_og"] ?? null;
    }

    public static function defaultOgImageUrl(): ?string
    {
        return static::ogImages()[static::DEFAULT_OG_COLLECTION] ?? null;
    }

    /**
     * Every media collection of the branding setting that holds a share image.
     *
     * @return array<int, string>
     */
    public static function ogCollections(): array
    {
        return [static::DEFAULT_OG_COLLECTION, ...array_map(fn (string $key) => "{$key}_og", array_keys(static::PAGES))];
    }

    /**
     * @return array<string, string> collection => URL
     */
    protected static function ogImages(): array
    {
        return Cache::rememberForever('seo:og-images', function (): array {
            $branding = Setting::query()->where('key', 'branding')->first();

            if (! $branding) {
                return [];
            }

            $urls = [];

            foreach (static::ogCollections() as $collection) {
                if ($media = $branding->getFirstMedia($collection)) {
                    $urls[$collection] = $media->hasGeneratedConversion('og') ? $media->getUrl('og') : $media->getUrl();
                }
            }

            return $urls;
        });
    }

    public static function forgetOgImages(): void
    {
        Cache::forget('seo:og-images');
    }
}
