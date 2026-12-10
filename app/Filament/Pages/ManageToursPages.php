<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Support\Icons\Heroicon;

class ManageToursPages extends ManageListingPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Tours Pages';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Tours Pages';

    protected static function heroes(): array
    {
        return [
            'tours_safari' => 'Safari Tours',
            'tours_trekking' => 'Kilimanjaro Trekking',
            'tours_zanzibar' => 'Zanzibar Holidays',
        ];
    }

    public static function defaults(): array
    {
        return [
            'tours_safari_hero_eyebrow' => 'Private Safari Itineraries',
            'tours_safari_hero_heading' => 'Tanzania Safari Tours',
            'tours_safari_hero_text' => 'Every safari below is a private, fully guided itinerary designed by our Tanzania-based team, from short escapes to Tarangire and the Ngorongoro Crater to longer journeys that follow the Great Migration across the Serengeti. Treat each one as a starting point: we adjust the pace, lodges and route to suit your travel dates, budget and interests.',
            'tours_safari_body_heading' => 'Private Tanzania Safaris, Planned Around You',
            'tours_safari_body' => '<p>A Tanzania safari with Serengeti Kingdom Adventures is always private: your own vehicle, your own guide and an itinerary shaped around your dates. Our safaris follow Tanzania\'s northern circuit, the country\'s most rewarding wildlife route, linking <strong>Tarangire National Park</strong>, <strong>Lake Manyara</strong>, the <strong>Ngorongoro Crater</strong> and the <strong>Serengeti</strong>.</p><h3>Choosing the right safari</h3><ul><li><strong>7–8 days:</strong> Tarangire\'s elephant herds, Lake Manyara and the Ngorongoro Crater, with a cultural day among the Hadzabe and Datoga.</li><li><strong>8–10 days in the Southern Serengeti:</strong> the wildebeest calving season around Ndutu, best from December to March.</li><li><strong>9–11 days in the Northern Serengeti:</strong> the Mara River crossings of the Great Migration, from July to October, with in-country flights to save travel time.</li></ul><p>Every itinerary can be adjusted: add a hot-air balloon flight over the Serengeti, a few days at the foot of Kilimanjaro, or finish on the beaches of Zanzibar. Prices shown are per person and depend on the season and the lodging category you choose.</p>',
            'tours_safari_seo_title' => 'Tanzania Safari Tours | Serengeti & Ngorongoro',
            'tours_safari_seo_description' => 'Private Tanzania safari tours to the Serengeti, Ngorongoro Crater and Tarangire, tailored by local experts. Compare itineraries, durations and prices.',

            'tours_trekking_hero_eyebrow' => 'Climb Mount Kilimanjaro',
            'tours_trekking_hero_heading' => 'Kilimanjaro Trekking Tours',
            'tours_trekking_hero_text' => 'Stand on Uhuru Peak, the Roof of Africa at 5,895 metres, with experienced local mountain guides and a full support crew. Each climb below shows its route, number of days and price. Longer itineraries give your body more time to acclimatise, which is the single biggest factor in reaching the summit safely.',
            'tours_trekking_body_heading' => 'Climbing Mount Kilimanjaro with Serengeti Kingdom Adventures',
            'tours_trekking_body' => '<p>At 5,895 metres, Uhuru Peak on <strong>Mount Kilimanjaro</strong> is the highest point in Africa, and one of the few great summits a fit walker can reach without technical climbing. The challenge is the altitude, which is why our climbs are built around acclimatisation, an experienced mountain crew and generous support on the mountain.</p><h3>What makes our Kilimanjaro climbs different</h3><ul><li>Five experienced crew members for every trekker, including a private portable toilet and shower.</li><li>Transition days in Arusha before and after the climb, so you start rested and finish in comfort.</li><li>A summit push from a high camp, giving you more time on the mountain\'s upper slopes.</li></ul><p>The best months to climb are January to mid-March and June to October, when the weather is driest. Many of our trekkers combine their climb with a safari in the Serengeti or a few days of rest on Zanzibar.</p>',
            'tours_trekking_seo_title' => 'Kilimanjaro Trekking Tours | Climb Kilimanjaro',
            'tours_trekking_seo_description' => 'Climb Mount Kilimanjaro with experienced local guides. Compare Kilimanjaro routes, trek lengths and prices, and plan your summit of Uhuru Peak.',

            'tours_zanzibar_hero_eyebrow' => 'Indian Ocean Escapes',
            'tours_zanzibar_hero_heading' => 'Zanzibar Beach Holidays',
            'tours_zanzibar_hero_text' => 'Unwind on white-sand beaches, wander the UNESCO-listed alleys of Stone Town and snorkel the coral reefs of the Indian Ocean. Book a Zanzibar holiday on its own, or add a few nights on the island after your safari or Kilimanjaro climb; we arrange the flights, transfers and hotels.',
            'tours_zanzibar_body_heading' => 'Zanzibar Holidays on Their Own or After a Safari',
            'tours_zanzibar_body' => '<p><strong>Zanzibar</strong> is the perfect way to end a Tanzania safari, or a destination in its own right. A short flight from Arusha takes you to the Indian Ocean: white-sand beaches, warm turquoise water and the UNESCO-listed alleys of <strong>Stone Town</strong>.</p><h3>What to expect</h3><ul><li>Stone Town\'s carved doors, markets and history on a guided walking tour.</li><li>Spice farm visits on the island long known as the Spice Island.</li><li>Boat trips to sandbanks and Prison Island, snorkelling over coral reefs, and sunset sails on a traditional dhow.</li></ul><p>We arrange the flights, transfers and beach hotel for you. The best weather is from June to October and from December to February; the long rains usually fall in April and May.</p>',
            'tours_zanzibar_seo_title' => 'Zanzibar Holiday Packages | Beach & Stone Town',
            'tours_zanzibar_seo_description' => 'Zanzibar holiday packages on their own or after a safari: beach hotels, Stone Town, spice tours and snorkelling, with flights and transfers arranged.',
        ];
    }
}
