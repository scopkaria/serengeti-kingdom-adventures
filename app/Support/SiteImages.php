<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Every photo and video on the site that does not belong to a single tour, destination,
 * lodge, post or page: chosen in the admin (Media → Site Images) from the media library
 * and stored on the branding setting, one collection per slot.
 */
class SiteImages
{
    /**
     * key => [section, label, where it shows, "image" or "video", multiple]
     *
     * @var array<string, array{0: string, 1: string, 2: string, 3?: string, 4?: bool}>
     */
    public const SLOTS = [
        'home_hero' => ['Homepage', 'Hero photo', 'The full-width photo at the top of the homepage (also shown while the hero video loads).'],
        'home_hero_video' => ['Homepage', 'Hero video', 'Optional: a short, silent video that plays behind the homepage heading. Leave empty to show the hero photo.', 'video'],
        'home_intro' => ['Homepage', 'Intro photo', 'The large photo beside the introduction.'],
        'home_collage' => ['Homepage', 'Intro second photo', 'The smaller photo overlapping the intro photo.'],
        'home_way_safari' => ['Homepage', '“Ways to travel”: Safari card', 'The photo on the Safari Tours card.'],
        'home_way_trekking' => ['Homepage', '“Ways to travel”: Kilimanjaro card', 'The photo on the Kilimanjaro Trekking card.'],
        'home_way_zanzibar' => ['Homepage', '“Ways to travel”: Zanzibar card', 'The photo on the Zanzibar Holidays card.'],
        'home_migration_map' => ['Homepage', 'Migration map', 'The Great Migration seasonal map.'],
        'home_expert_photo' => ['Homepage', 'Safari expert photo', 'The round photo on the “Let’s plan your safari” card.'],
        'home_impact' => ['Homepage', 'Impact banner photo', 'The background of the dark community-impact banner.'],
        'home_videos' => ['Homepage', 'Safari in motion videos', 'The videos in the “Safari in motion” section (shown in this order).', 'video', true],
        'plan_safari_hero' => ['Plan Your Safari', 'Hero photo', 'The photo at the top of the trip request page.'],
        'about_hero' => ['About Us', 'Hero photo', 'The photo at the top of the About Us page.'],
        'about_split' => ['About Us', 'Story photo', 'The photo beside the company story.'],
        'contact_hero' => ['Contact', 'Hero photo', 'The photo at the top of the Contact page.'],
        'charity_hero' => ['Charity', 'Hero photo', 'The photo at the top of the Charity page.'],
        'charity_spotlight_1' => ['Charity', 'First banner photo', 'The first photo banner on the Charity page.'],
        'charity_spotlight_2' => ['Charity', 'Second banner photo', 'The second photo banner on the Charity page.'],
        'zanzibar_guide_hero' => ['Zanzibar Guide', 'Hero photo', 'The photo at the top of the Zanzibar guide page.'],
        'zanzibar_ocean' => ['Zanzibar Guide', 'Ocean adventures photo', ''],
        'zanzibar_culture' => ['Zanzibar Guide', 'Culture & heritage photo', ''],
        'zanzibar_nature' => ['Zanzibar Guide', 'Nature & wildlife photo', ''],
        'zanzibar_spice' => ['Zanzibar Guide', 'Spice island photo', ''],
        'migration_hero' => ['Great Migration', 'Hero photo', 'The photo at the top of the Great Migration page.'],
        'migration_gallery' => ['Great Migration', 'Gallery', 'The photo gallery on the Great Migration page.', 'image', true],
        'experiences_hero' => ['Safari Experiences', 'Hero photo', 'The photo at the top of the Safari Experiences page.'],
        'experience_migration' => ['Safari Experiences', 'Great Migration card', ''],
        'experience_balloon' => ['Safari Experiences', 'Hot Air Balloon card', ''],
        'experience_cultural' => ['Safari Experiences', 'Cultural Encounters card', ''],
        'experience_game_drives' => ['Safari Experiences', 'Private Game Drives card', ''],
        'experience_walking' => ['Safari Experiences', 'Walking Safaris card', ''],
        'experience_night' => ['Safari Experiences', 'Night Game Drives card', ''],
        'experience_fly_in' => ['Safari Experiences', 'Fly-In Safaris card', ''],
        'experience_photo' => ['Safari Experiences', 'Photographic Safaris card', ''],
        'mountains_hero' => ['Mountains', 'Hero photo', 'The photo at the top of the Mountains page.'],
        'cycling_hero' => ['Cycling', 'Hero photo', 'The photo at the top of the Cycling page (also shown while the hero video loads).'],
        'cycling_hero_video' => ['Cycling', 'Hero video', 'Optional: a short, silent clip that plays behind the Cycling page heading.', 'video'],
        'cycling_videos' => ['Cycling', 'Videos', 'The videos on the Cycling page (shown in this order).', 'video', true],
        'cycling_gallery' => ['Cycling', 'Photo gallery', 'The photos at the foot of the Cycling page.', 'image', true],
        'culture_hero' => ['Cultures', 'Hero photo', 'The photo at the top of the Cultures of Tanzania page.'],
        'add_ons_hero' => ['Add-ons', 'Hero photo', 'The photo at the top of the Add-ons page.'],
        'wishlist_hero' => ['Wishlist', 'Hero photo', 'The photo behind the wishlist pages.'],
        'packing_list_hero' => ['Kilimanjaro Packing List', 'Hero photo', 'The photo at the top of the Kilimanjaro packing list page and in the packing guide email.'],
        'resources_hero' => ['Resources', 'Hero photo', 'The photo at the top of the Resources page (logos, photos and videos to download).'],
        'newsletter_popup' => ['Newsletter Popup', 'Photo', 'The photo beside the newsletter sign-up popup.'],
    ];

    public static function isVideo(string $key): bool
    {
        return (static::SLOTS[$key][3] ?? 'image') === 'video';
    }

    public static function isMultiple(string $key): bool
    {
        return static::SLOTS[$key][4] ?? false;
    }

    public static function media(string $key): ?Media
    {
        return static::all($key)->first();
    }

    /**
     * @return Collection<int, Media>
     */
    public static function all(string $key): Collection
    {
        // Loaded once per request (kept in the container, so it never outlives the app).
        if (! app()->bound('site-images.media')) {
            $branding = Setting::query()->where('key', 'branding')->with('media')->first();
            app()->instance('site-images.media', $branding
                ? $branding->media->sortBy('order_column')->groupBy('collection_name')->all()
                : []);
        }

        return collect(app('site-images.media')[$key] ?? []);
    }

    /**
     * The URL of a slot's photo (a resized version when there is one), or the fallback.
     */
    public static function url(string $key, string $conversion = 'hero', ?string $fallback = null): ?string
    {
        return MediaPreview::url(static::media($key), $conversion) ?: $fallback;
    }

    public static function alt(string $key, string $fallback): string
    {
        return static::media($key)?->getCustomProperty('alt_text') ?: $fallback;
    }

    /**
     * Forget what was loaded (after the admin changes a slot, or between tests).
     */
    public static function flush(): void
    {
        app()->forgetInstance('site-images.media');
    }

    /**
     * @return array<string, array<string, array{0: string, 1: string, 2: string, 3?: string, 4?: bool}>> section => slots
     */
    public static function sections(): array
    {
        $sections = [];

        foreach (static::SLOTS as $key => $slot) {
            $sections[$slot[0]][$key] = $slot;
        }

        return $sections;
    }
}
