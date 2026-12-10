<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Support\Icons\Heroicon;

class ManageAccommodationPage extends ManageListingPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Lodges Page';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Accommodation Page';

    protected static function heroes(): array
    {
        return ['accommodation' => 'Accommodation'];
    }

    public static function defaults(): array
    {
        return [
            'accommodation_hero_eyebrow' => "Where You'll Stay",
            'accommodation_hero_heading' => 'Safari Lodges & Tented Camps in Tanzania',
            'accommodation_hero_text' => 'Every stay we recommend is hand-picked by our Tanzania-based team: canvas camps that follow the Great Migration across the Serengeti, lodges perched on the rim of the Ngorongoro Crater, riverside retreats in Tarangire, and barefoot beach hideaways on Zanzibar. Each one is chosen for its location, its guiding, and the way it makes you feel at the end of a long day in the bush.',
            'accommodation_body_heading' => 'Choosing Your Safari Lodges and Camps',
            'accommodation_body' => '<p>Where you stay shapes your safari as much as where you go. We choose lodges and tented camps for their <strong>location</strong>, close to the wildlife and the park gates, for the quality of their <strong>guiding and service</strong>, and for the atmosphere they create at the end of a day in the bush.</p><h3>Tented camps or lodges?</h3><p>Tented camps put you closer to the sounds of the bush, with canvas walls, en-suite bathrooms and often an outdoor shower. Lodges offer solid walls, larger common areas and, in the highlands around Karatu, fireplaces for the cool evenings. Many of our itineraries combine both.</p><p>Our tours are offered in Adventure, Premium and Premium Plus lodging categories, so you can balance comfort and budget across your trip. Ask us about any lodge on this page and we will check availability and build the rest of your itinerary around it.</p>',
            'accommodation_seo_title' => 'Tanzania Safari Lodges & Tented Camps | Where to Stay',
            'accommodation_seo_description' => 'Hand-picked Tanzania safari lodges and tented camps in the Serengeti, Ngorongoro, Tarangire and Zanzibar, chosen by our local safari experts.',
        ];
    }
}
