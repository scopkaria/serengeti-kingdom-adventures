<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Support\Icons\Heroicon;

class ManageDestinationsPage extends ManageListingPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Destinations Page';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Destinations Page';

    protected static function heroes(): array
    {
        return ['destinations' => 'Destinations'];
    }

    public static function defaults(): array
    {
        return [
            'destinations_hero_eyebrow' => 'Where We Go',
            'destinations_hero_heading' => 'Tanzania Safari Destinations',
            'destinations_hero_text' => 'From the endless plains of the Serengeti and the wildlife-filled Ngorongoro Crater to the baobabs of Tarangire, the flamingos of Lake Natron, the slopes of Kilimanjaro and the beaches of Zanzibar, these are the places our team knows best. Explore each destination to discover its wildlife, the best time to visit and the itineraries that go there.',
            'destinations_body_heading' => 'Where to Go on Safari in Tanzania',
            'destinations_body' => '<p>Tanzania holds some of Africa\'s greatest wildlife areas within a few hours of each other. Most of our journeys follow the <strong>northern safari circuit</strong>, starting in Arusha and continuing through Tarangire, Lake Manyara and the Ngorongoro Crater to the Serengeti.</p><h3>Matching the destination to the season</h3><ul><li><strong>December to March:</strong> the Great Migration\'s calving season in the Southern Serengeti and Ndutu.</li><li><strong>April to June:</strong> the herds move through the Central Serengeti and the Western Corridor.</li><li><strong>June to October:</strong> the dry season, with superb game viewing in Tarangire and the Mara River crossings in the Northern Serengeti.</li><li><strong>All year:</strong> the Ngorongoro Crater, the Central Serengeti\'s big cats, Lake Eyasi and Zanzibar.</li></ul><p>Each destination page explains the wildlife, the best time to visit, how to get there and the lodges we recommend. Not sure where to start? Tell us when you can travel and what you would love to see, and we will suggest the right combination.</p>',
            'destinations_seo_title' => 'Tanzania Safari Destinations | Serengeti to Zanzibar',
            'destinations_seo_description' => 'Explore Tanzania\'s top safari destinations with local experts: the Serengeti, Ngorongoro Crater, Tarangire, Kilimanjaro, Zanzibar and more.',
        ];
    }
}
