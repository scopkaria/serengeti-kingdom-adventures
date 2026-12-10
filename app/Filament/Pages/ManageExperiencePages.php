<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

/**
 * The Cultures of Tanzania page (/culture) and the Add-ons page (/add-ons): hero photo and
 * text, the text under the list, and SEO. The cultures and add-ons themselves are under
 * Trips.
 */
class ManageExperiencePages extends ManageListingPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Culture & Add-ons Pages';

    protected static ?int $navigationSort = 7;

    protected static ?string $title = 'Culture & Add-ons Pages';

    protected static function heroes(): array
    {
        return ['culture' => 'Cultures of Tanzania', 'add_ons' => 'Add-ons'];
    }

    /**
     * Untouched default text is shown in the visitor's language (lang/*.json).
     */
    public static function copy(string $key): ?string
    {
        return Setting::copy($key, static::defaults()[$key] ?? null);
    }

    public static function defaults(): array
    {
        return [
            'culture_hero_eyebrow' => 'People of Northern Tanzania',
            'culture_hero_heading' => 'Cultures of Tanzania',
            'culture_hero_text' => 'More than 120 peoples call Tanzania home. On safari you can meet three of the most remarkable: the Maasai herders of the plains, the Datoga pastoralists and blacksmiths of Lake Eyasi and Mount Hanang, and the Hadzabe, among the last hunter-gatherers in Africa.',
            'culture_body_heading' => 'Visiting With Respect',
            'culture_body' => '<p>Every cultural visit we arrange is agreed with the community and led by a local guide from it. Ask before you take photographs, follow your guide’s lead, and come curious: the best visits are conversations, not performances.</p><p>A cultural visit can be added to almost any safari in northern Tanzania. Tell us which people you would like to meet when you plan your trip.</p>',
            'culture_seo_title' => 'Cultures of Tanzania: Maasai, Datoga & Hadzabe People',
            'culture_seo_description' => 'Meet the peoples of northern Tanzania on safari: the Maasai of the plains, the Datoga of Lake Eyasi and Hanang, and the Hadzabe hunter-gatherers.',
            'add_ons_hero_eyebrow' => 'Make Your Trip Your Own',
            'add_ons_hero_heading' => 'Add-ons for Any Trip',
            'add_ons_hero_text' => 'Add a guided bike ride, a sunrise balloon flight over the Serengeti or a tour of Arusha town to any safari, Kilimanjaro climb or beach holiday. Tick the ones you would like when you request your trip and we add them to your estimate.',
            'add_ons_body_heading' => 'How Add-ons Work',
            'add_ons_body' => '<p>Add-ons are not trips of their own: they fit into the package you choose. Tick them on the trip request form and the price is added for each traveller, so you see your estimate straight away. We then plan each add-on into your itinerary on the day and at the place that suits it best, and confirm the final price in your quote.</p>',
            'add_ons_seo_title' => 'Safari Add-ons: Balloon Safari, Bike Rides & Town Tour',
            'add_ons_seo_description' => 'Add a hot air balloon safari, a guided bike ride or an Arusha town tour to any Tanzania safari, Kilimanjaro climb or Zanzibar holiday.',
        ];
    }
}
