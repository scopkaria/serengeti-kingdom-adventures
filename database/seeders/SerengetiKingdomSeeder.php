<?php

namespace Database\Seeders;

use App\Models\Destination;
use App\Models\Page;
use App\Models\Setting;
use App\Models\Tour;
use App\Models\TourCategory;
use App\Support\SiteImages;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Spatie\MediaLibrary\HasMedia;

/**
 * The starting content for Serengeti Kingdom Adventures: contact settings, the logo,
 * destinations, tours, the text pages and the site photos (from database/seeders/images).
 *
 * Runs once: it records that it ran in the "content_seeded" setting and does nothing on
 * later runs, so it is safe to call on every deploy. Everything is editable in the admin.
 *
 *   php artisan db:seed --class=SerengetiKingdomSeeder --force
 */
class SerengetiKingdomSeeder extends Seeder
{
    protected const IMAGES = __DIR__.'/images';

    public function run(): void
    {
        if (Setting::get('content_seeded')) {
            $this->command?->info('Serengeti Kingdom content already seeded: skipped.');

            return;
        }

        $this->settings();
        $destinations = $this->destinations();
        $this->tours($destinations);
        $this->pages();
        $this->siteImages();

        Setting::set('content_seeded', now()->toDateTimeString());
        Cache::forget('setting:logo_url');
        SiteImages::flush();
    }

    protected function settings(): void
    {
        foreach ([
            'contact_email' => 'info@serengetikingdomadventures.com',
            'contact_phone' => '+255 762 298 391',
            'us_phone' => '',
            'us_contact_name' => '',
            'us_contact_role' => '',
            'address' => 'Arusha, Tanzania',
        ] as $key => $value) {
            Setting::set($key, $value);
        }

        $branding = Setting::branding();
        $branding->clearMediaCollection('logo');
        $branding->addMedia(static::IMAGES.'/brand/logo-horizontal.png')
            ->preservingOriginal()
            ->withCustomProperties(['alt_text' => 'Serengeti Kingdom Adventures'])
            ->toMediaCollection('logo');
    }

    /**
     * @return array<string, Destination> slug => destination
     */
    protected function destinations(): array
    {
        $created = [];

        foreach ($this->destinationData() as $slug => $data) {
            // An empty translatable list would be stored as a plain "[]": leave it out.
            $data = array_filter($data, fn ($value) => $value !== []);

            $destination = Destination::updateOrCreate(['slug' => $slug], $data + [
                'country' => 'Tanzania',
                'is_published' => true,
            ]);

            $this->attachFolder($destination, $slug, 'gallery', $data['name']);
            $created[$slug] = $destination;
        }

        return $created;
    }

    /**
     * @param  array<string, Destination>  $destinations
     */
    protected function tours(array $destinations): void
    {
        $categories = [];

        foreach (['Wildlife Safaris', 'Great Migration', 'Kilimanjaro Climbs', 'Beach Holidays', 'Day Trips'] as $name) {
            $categories[$name] = TourCategory::firstOrCreate(['name' => $name]);
        }

        foreach ($this->tourData() as $slug => $data) {
            $stops = $data['stops'];
            $images = $data['images'];
            $tourCategories = $data['categories'];
            unset($data['stops'], $data['images'], $data['categories']);

            $tour = Tour::updateOrCreate(['slug' => $slug], $data + [
                'currency' => 'USD',
                'is_published' => true,
                'inclusions' => $this->inclusions($data['type']),
                'exclusions' => $this->exclusions($data['type']),
            ]);

            $tour->categories()->sync(collect($tourCategories)->map(fn (string $name) => $categories[$name]->id)->all());

            $sync = [];
            foreach ($stops as $order => $stop) {
                [$destinationSlug, $transport] = array_pad(explode(':', $stop), 2, 'drive');
                $sync[$destinations[$destinationSlug]->id] = ['sort_order' => $order, 'transport' => $transport];
            }
            $tour->destinations()->sync($sync);

            foreach ($images as $index => $image) {
                $this->attach($tour, $image, $index === 0 ? 'featured_image' : 'gallery', $data['name']);
            }
        }
    }

    protected function pages(): void
    {
        foreach ($this->pageData() as $slug => [$title, $body, $description]) {
            Page::updateOrCreate(['slug' => $slug], [
                'title' => $title,
                'body' => $body,
                'meta_description' => $description,
                'is_published' => true,
            ]);
        }
    }

    protected function siteImages(): void
    {
        $branding = Setting::branding();

        $slots = [
            'home_hero' => ['serengeti-national-park/serengeti-national-park-01.jpg', 'Giraffes beneath an acacia tree at sunset in the Serengeti'],
            'home_intro' => ['serengeti-national-park/serengeti-national-park-06.jpg', 'A lion resting on a granite kopje in the Serengeti'],
            'home_collage' => ['ngorongoro-crater/ngorongoro-crater-02.jpg', 'Zebras on the floor of the Ngorongoro Crater'],
            'home_way_safari' => ['serengeti-national-park/serengeti-national-park-04.jpg', 'A cheetah on a termite mound in the Serengeti'],
            'home_way_trekking' => ['mount-kilimanjaro/mount-kilimanjaro-01.jpg', 'The snow-capped summit of Mount Kilimanjaro'],
            'home_way_zanzibar' => ['zanzibar/zanzibar-01.jpg', 'Turquoise water and white sand on Zanzibar'],
            'home_impact' => ['maasai-culture/maasai-culture-01.jpg', 'Maasai men in traditional dress'],
            'plan_safari_hero' => ['serengeti-national-park/serengeti-national-park-07.jpg', 'Giraffes on the Serengeti plains'],
            'about_hero' => ['serengeti-national-park/serengeti-national-park-03.jpg', 'A lioness with her cubs in the Serengeti'],
            'about_split' => ['safari-experiences/safari-experiences-03.jpg', 'A safari vehicle on a game drive in Tanzania'],
            'contact_hero' => ['tarangire-national-park/tarangire-national-park-02.jpg', 'A line of elephants crossing Tarangire National Park'],
            'zanzibar_guide_hero' => ['zanzibar/zanzibar-02.jpg', 'A traditional dhow on a Zanzibar beach'],
            'zanzibar_ocean' => ['zanzibar/zanzibar-03.jpg', 'A dhow sailing at sunset off Zanzibar'],
            'zanzibar_culture' => ['zanzibar/zanzibar-06.jpg', 'A narrow street in Stone Town, Zanzibar'],
            'zanzibar_nature' => ['zanzibar/zanzibar-05.jpg', 'Palm-fringed coastline on Zanzibar'],
            'zanzibar_spice' => ['zanzibar/zanzibar-08.jpg', 'A wooden dhow moored off Zanzibar'],
            'migration_hero' => ['migration-crossing/migration-crossing-01.jpg', 'Wildebeest crossing the Mara River during the Great Migration'],
            'experiences_hero' => ['safari-experiences/safari-experiences-01.jpg', 'Hot-air balloons over the Serengeti at sunrise'],
            'experience_migration' => ['great-migration/great-migration-01.jpg', 'Wildebeest running across the Serengeti'],
            'experience_balloon' => ['safari-experiences/safari-experiences-02.jpg', 'A hot-air balloon over the Serengeti at dawn'],
            'experience_cultural' => ['maasai-culture/maasai-culture-01.jpg', 'Maasai men in traditional dress'],
            'experience_game_drives' => ['safari-experiences/safari-experiences-08.jpg', 'A safari vehicle watching a cheetah'],
            'experience_walking' => ['arusha-national-park/arusha-national-park-04.jpg', 'A walking safari with an armed ranger in Arusha National Park'],
            'experience_night' => ['safari-experiences/safari-experiences-05.jpg', 'Buffalo beneath acacias at sunset'],
            'experience_fly_in' => ['nyerere-national-park/nyerere-national-park-01.jpg', 'The Rufiji River from the air in Nyerere National Park'],
            'experience_photo' => ['safari-experiences/safari-experiences-04.jpg', 'A wildlife photographer on safari'],
            'mountains_hero' => ['mount-kilimanjaro/mount-kilimanjaro-08.jpg', 'Mount Kilimanjaro above the clouds'],
            'packing_list_hero' => ['mount-kilimanjaro/mount-kilimanjaro-03.jpg', 'Climbers on the snow near the summit of Kilimanjaro'],
            'newsletter_popup' => ['serengeti-national-park/serengeti-national-park-05.jpg', 'A male lion walking through the grass'],
            'wishlist_hero' => ['serengeti-national-park/serengeti-national-park-08.jpg', 'Zebras and wildebeest on the Serengeti'],
            'resources_hero' => ['ngorongoro-crater/ngorongoro-crater-01.jpg', 'Clouds pouring over the rim of the Ngorongoro Crater'],
        ];

        foreach ($slots as $collection => [$path, $alt]) {
            $branding->clearMediaCollection($collection);
            $this->attach($branding, $path, $collection, $alt);
        }

        foreach (['great-migration/great-migration-02.jpg', 'great-migration/great-migration-03.jpg', 'migration-crossing/migration-crossing-02.jpg', 'great-migration/great-migration-04.jpg', 'great-migration/great-migration-05.jpg', 'migration-crossing/migration-crossing-03.jpg'] as $path) {
            $this->attach($branding, $path, 'migration_gallery', 'The Great Migration in the Serengeti');
        }
    }

    protected function attachFolder(HasMedia $model, string $folder, string $collection, string $alt): void
    {
        foreach (collect(File::files(static::IMAGES.'/'.$folder))->sortBy(fn ($file) => $file->getFilename()) as $file) {
            $this->attach($model, $folder.'/'.$file->getFilename(), $collection, $alt);
        }
    }

    protected function attach(HasMedia $model, string $path, string $collection, string $alt): void
    {
        $model->addMedia(static::IMAGES.'/'.$path)
            ->preservingOriginal()
            ->withCustomProperties(['alt_text' => $alt])
            ->toMediaCollection($collection);
    }

    /**
     * @return array<int, string>
     */
    protected function inclusions(string $type): array
    {
        return match ($type) {
            'trekking' => [
                'Kilimanjaro park fees, camping or hut fees and rescue fees',
                'Professional mountain guide, assistant guides, porters and cook',
                'All meals on the mountain and treated drinking water',
                'Tents, sleeping mats and mess tent (Machame) or huts (Marangu)',
                'Oxygen and pulse oximeter checks twice a day',
                'Airport transfers and transport to and from the gate',
                'One night in Moshi or Arusha before and after the climb',
            ],
            'zanzibar' => [
                'Accommodation on a bed-and-breakfast basis',
                'Zanzibar airport and ferry transfers',
                'Guided Stone Town walking tour',
                'Spice farm tour with lunch',
                'Bottled drinking water on excursions',
            ],
            default => [
                'Private 4x4 safari vehicle with pop-up roof',
                'Professional English-speaking driver-guide',
                'All park and conservation fees',
                'Accommodation and meals as listed in the itinerary',
                'Bottled drinking water during game drives',
                'Airport pick-up and drop-off',
            ],
        };
    }

    /**
     * @return array<int, string>
     */
    protected function exclusions(string $type): array
    {
        return [
            'International flights and Tanzania visa',
            'Travel and medical insurance',
            $type === 'trekking' ? 'Tips for the mountain crew' : 'Tips for your guide and lodge staff',
            'Drinks other than water, and personal expenses',
            'Optional activities such as balloon flights',
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected function destinationData(): array
    {
        return [
            'serengeti-national-park' => [
                'name' => 'Serengeti National Park',
                'is_featured' => true,
                'latitude' => -2.3333, 'longitude' => 34.8333,
                'tagline' => 'The lion’s kingdom: endless golden plains, big cats and the Great Migration.',
                'best_time_to_visit' => 'All year; June to October for dry-season game viewing, January to March for the calving season',
                'key_facts' => [
                    ['label' => 'Size', 'value' => '14,763 km²'],
                    ['label' => 'Best for', 'value' => 'Big cats & the migration'],
                    ['label' => 'Best time', 'value' => 'All year'],
                    ['label' => 'From Arusha', 'value' => '1 hr flight or a full day by road'],
                ],
                'description' => '<p>The name Serengeti comes from the Maasai word for “endless plains”, and once you are out on the grass you understand why. This is the heart of our kingdom: a UNESCO World Heritage Site where lions doze on granite kopjes, cheetahs scan the horizon from termite mounds and leopards drape themselves over the branches of sausage trees.</p><h2>The Great Migration</h2><p>Around 1.5 million wildebeest, with hundreds of thousands of zebras and gazelles, move through the Serengeti in a year-round circle that follows the rain. From January to March they gather on the southern plains to give birth; from July to October they cross the Mara River in the far north. We plan your camps around the month you travel so you stay close to the herds.</p><h2>Beyond the Herds</h2><p>Even without the migration, the central Serengeti around Seronera has some of the best resident wildlife in Africa all year: lions, leopards, cheetahs, hyenas, elephants, giraffes and more than 500 species of birds. A sunrise hot-air balloon flight over the plains is one of the great safari experiences.</p>',
                'highlights' => '<ul><li><strong>Big cats</strong>Lions on the kopjes, cheetahs on the open plains and leopards along the Seronera River.</li><li><strong>The Great Migration</strong>Calving in the south from January to March and river crossings in the north from July to October.</li><li><strong>Balloon safaris</strong>A silent sunrise flight over the plains, followed by breakfast in the bush.</li><li><strong>Endless horizons</strong>Some of the widest open landscapes and best sunsets in Africa.</li></ul>',
                'faqs' => [
                    ['question' => 'How many days should I spend in the Serengeti?', 'answer' => 'We recommend at least two nights, and three or more if you want to follow the migration or combine the central and northern areas of the park.'],
                    ['question' => 'When can I see the river crossings?', 'answer' => 'The Mara River crossings usually happen between July and October in the northern Serengeti. They depend on the rain, so no date is guaranteed, but our guides know where the herds are gathering.'],
                    ['question' => 'Can we fly to the Serengeti?', 'answer' => 'Yes. Light aircraft fly from Arusha to several airstrips in the park in about an hour. Many guests drive in via the Ngorongoro Crater and fly out to save time.'],
                ],
                'meta_title' => 'Serengeti National Park Safari',
                'meta_description' => 'Private Serengeti safaris with local guides: big cats, the Great Migration and balloon flights over the endless plains of Tanzania.',
            ],
            'ngorongoro-crater' => [
                'name' => 'Ngorongoro Crater',
                'is_featured' => true,
                'latitude' => -3.1750, 'longitude' => 35.5875,
                'tagline' => 'A wildlife paradise inside the world’s largest unbroken volcanic caldera.',
                'best_time_to_visit' => 'All year; June to October is driest',
                'key_facts' => [
                    ['label' => 'Crater floor', 'value' => 'About 260 km²'],
                    ['label' => 'Rim height', 'value' => 'About 2,300 m'],
                    ['label' => 'Best for', 'value' => 'Black rhino & lions'],
                    ['label' => 'From Arusha', 'value' => 'About 3 hours by road'],
                ],
                'description' => '<p>Three million years ago a huge volcano collapsed on itself and left the Ngorongoro Crater: a bowl 600 metres deep and around 20 kilometres across, filled with grassland, swamps, a soda lake and forest. Around 25,000 large animals live inside, which makes a game drive on the crater floor one of the most rewarding days on any Tanzania safari.</p><h2>What You Can See</h2><p>The crater is one of the best places in Tanzania to see the endangered black rhino. Lions, spotted hyenas, elephants, buffalo, hippos, zebras and wildebeest are all here, and flamingos gather on Lake Magadi.</p><h2>The Conservation Area</h2><p>The crater sits inside the Ngorongoro Conservation Area, where Maasai herders live alongside the wildlife. It is easy to add a visit to a Maasai village, the Olduvai Gorge, where some of the earliest human fossils were found, or the quieter Empakaai Crater.</p>',
                'highlights' => '<ul><li><strong>Black rhino</strong>One of the few places in East Africa where you have a real chance of seeing them.</li><li><strong>A full day on the crater floor</strong>Lions, elephants, hippos and huge herds in one spectacular setting.</li><li><strong>Views from the rim</strong>Lodges perched on the edge with views straight down into the crater.</li><li><strong>Maasai culture</strong>Visit a Maasai boma and learn about life in the highlands.</li></ul>',
                'faqs' => [
                    ['question' => 'How long is a crater game drive?', 'answer' => 'Vehicles may spend up to six hours on the crater floor. We usually go down early in the morning and have a picnic lunch by a hippo pool.'],
                    ['question' => 'Is it cold at Ngorongoro?', 'answer' => 'Yes, the rim is about 2,300 metres high, so mornings and evenings are cool all year. Bring a warm fleece or jacket.'],
                ],
                'meta_title' => 'Ngorongoro Crater Safari',
                'meta_description' => 'Explore the Ngorongoro Crater on a private safari: black rhino, lions and huge herds inside the world’s largest unbroken volcanic caldera.',
            ],
            'tarangire-national-park' => [
                'name' => 'Tarangire National Park',
                'is_featured' => true,
                'latitude' => -3.8333, 'longitude' => 36.0000,
                'tagline' => 'Ancient baobabs, a lifeline river and some of Africa’s largest elephant herds.',
                'best_time_to_visit' => 'June to October, when animals crowd the Tarangire River',
                'key_facts' => [
                    ['label' => 'Size', 'value' => '2,850 km²'],
                    ['label' => 'Best for', 'value' => 'Elephants & baobabs'],
                    ['label' => 'Best time', 'value' => 'June to October'],
                    ['label' => 'From Arusha', 'value' => 'About 2 hours by road'],
                ],
                'description' => '<p>Tarangire is often the first park on a northern Tanzania safari, and it is a wonderful start. Giant baobab trees, some of them more than a thousand years old, stand over golden grassland, and in the dry season the Tarangire River draws enormous numbers of animals.</p><h2>Elephant Country</h2><p>Herds of hundreds of elephants gather along the river between June and October, together with buffalo, zebras, wildebeest, giraffes and the lions, leopards and cheetahs that follow them. Tarangire is also excellent for birds, with more than 500 species recorded.</p><h2>Quieter Than the Big Names</h2><p>Because it is less famous than the Serengeti, Tarangire is often quieter, and its tented camps are some of the most atmospheric in the country.</p>',
                'highlights' => '<ul><li><strong>Huge elephant herds</strong>Hundreds of elephants along the river in the dry season.</li><li><strong>Baobab landscapes</strong>Iconic, ancient trees that make every photo special.</li><li><strong>Tree-climbing pythons and lions</strong>Look up: wildlife here often rests in the branches.</li><li><strong>Birdlife</strong>More than 500 species, from hornbills to lovebirds.</li></ul>',
                'faqs' => [
                    ['question' => 'Is Tarangire worth visiting?', 'answer' => 'Yes. It is only two hours from Arusha and has some of the best elephant viewing in Africa, especially from June to October.'],
                ],
                'meta_title' => 'Tarangire National Park Safari',
                'meta_description' => 'Tarangire National Park safaris: giant baobabs, huge elephant herds and quiet game drives just two hours from Arusha.',
            ],
            'lake-manyara-national-park' => [
                'name' => 'Lake Manyara National Park',
                'latitude' => -3.4833, 'longitude' => 35.8167,
                'tagline' => 'Flamingos, forest and the famous tree-climbing lions beneath the Rift Valley wall.',
                'best_time_to_visit' => 'All year; November to June for flamingos and birds',
                'key_facts' => [
                    ['label' => 'Size', 'value' => '325 km²'],
                    ['label' => 'Best for', 'value' => 'Birds & tree-climbing lions'],
                    ['label' => 'Ideal visit', 'value' => 'Half or full day'],
                    ['label' => 'From Arusha', 'value' => 'About 2 hours by road'],
                ],
                'description' => '<p>Lake Manyara is a small park packed with variety. Groundwater forest, acacia woodland and a shallow soda lake lie at the foot of the Great Rift Valley escarpment, and the park is known for its lions that rest in the branches of acacia trees.</p><h2>A Paradise for Birds</h2><p>Flamingos, pelicans, storks and hundreds of other species gather along the lake shore. Troops of baboons, blue monkeys, elephants, giraffes and hippos are common.</p><h2>On the Way to the Crater</h2><p>Manyara sits on the road between Arusha and the Ngorongoro Crater, so it fits easily into a safari itinerary, and the village of Mto wa Mbu nearby is great for a cultural walk.</p>',
                'highlights' => '<ul><li><strong>Tree-climbing lions</strong>One of the few places where lions regularly rest in trees.</li><li><strong>Flamingos and pelicans</strong>Thousands of water birds on the soda lake.</li><li><strong>Rift Valley scenery</strong>A dramatic escarpment wall above lush forest.</li></ul>',
                'faqs' => [],
                'meta_title' => 'Lake Manyara National Park Safari',
                'meta_description' => 'Lake Manyara safaris: flamingos, tree-climbing lions and forest beneath the Great Rift Valley, on the way to the Ngorongoro Crater.',
            ],
            'arusha-national-park' => [
                'name' => 'Arusha National Park',
                'latitude' => -3.2500, 'longitude' => 36.8500,
                'tagline' => 'Mount Meru, colobus monkeys and walking safaris on our doorstep.',
                'best_time_to_visit' => 'All year; June to February is driest',
                'key_facts' => [
                    ['label' => 'Size', 'value' => '552 km²'],
                    ['label' => 'Best for', 'value' => 'Walking & canoe safaris'],
                    ['label' => 'Highest point', 'value' => 'Mount Meru, 4,566 m'],
                    ['label' => 'From Arusha', 'value' => 'About 45 minutes'],
                ],
                'description' => '<p>Arusha National Park is the perfect first or last day of a trip. Less than an hour from town, it climbs from the Momella Lakes, pink with flamingos, through mountain forest full of black-and-white colobus monkeys to the slopes of Mount Meru.</p><h2>Safari on Foot</h2><p>This is one of the few parks in northern Tanzania where you can walk with an armed ranger among giraffes, buffalo and zebras. Canoe safaris on the Momella Lakes are another unusual way to explore.</p><h2>Mount Meru</h2><p>Tanzania’s second-highest mountain is a fantastic three- or four-day climb, and a great way to acclimatise before Kilimanjaro.</p>',
                'highlights' => '<ul><li><strong>Walking safaris</strong>Explore on foot with an armed park ranger.</li><li><strong>Colobus monkeys</strong>Black-and-white colobus in the Ngurdoto forest.</li><li><strong>Momella Lakes</strong>Flamingos, canoeing and views of Kilimanjaro on clear days.</li></ul>',
                'faqs' => [],
                'meta_title' => 'Arusha National Park Day Trip & Walking Safari',
                'meta_description' => 'Arusha National Park day trips: walking safaris, canoeing on the Momella Lakes and colobus monkeys beneath Mount Meru.',
            ],
            'mount-kilimanjaro' => [
                'name' => 'Mount Kilimanjaro',
                'is_featured' => true,
                'latitude' => -3.0674, 'longitude' => 37.3556,
                'tagline' => 'The Roof of Africa: the world’s highest free-standing mountain at 5,895 metres.',
                'best_time_to_visit' => 'January to mid-March and June to October',
                'key_facts' => [
                    ['label' => 'Summit', 'value' => 'Uhuru Peak, 5,895 m'],
                    ['label' => 'Days to climb', 'value' => '6 to 9'],
                    ['label' => 'Best time', 'value' => 'Jan–Mar & Jun–Oct'],
                    ['label' => 'Gateway town', 'value' => 'Moshi'],
                ],
                'description' => '<p>Kilimanjaro rises alone from the plains of northern Tanzania, its snowy summit visible for more than a hundred kilometres. No ropes or climbing experience are needed: with good preparation, a sensible pace and an experienced crew, ordinary hikers reach the top every day.</p><h2>Five Climates in a Week</h2><p>The climb passes through farmland, rainforest, heather and moorland with giant groundsels, alpine desert and finally the glaciers and ice cliffs of the summit. The final push to Uhuru Peak starts around midnight so you reach the crater rim at sunrise.</p><h2>Choosing a Route</h2><p>We recommend the Machame and Lemosho routes for their scenery and good acclimatisation, and the Marangu route for climbers who prefer to sleep in huts. More days on the mountain means a better chance of reaching the summit.</p>',
                'highlights' => '<ul><li><strong>Uhuru Peak</strong>Stand on the highest point in Africa at sunrise.</li><li><strong>Glaciers and ice cliffs</strong>Ancient ice on the equator.</li><li><strong>Above the clouds</strong>Camps with views over a sea of cloud.</li></ul>',
                'faqs' => [
                    ['question' => 'Do I need climbing experience?', 'answer' => 'No technical experience is needed, but you should be fit enough to walk for six to eight hours a day. The biggest challenge is altitude, which is why we recommend routes of at least seven days.'],
                    ['question' => 'What is the best route?', 'answer' => 'For most climbers we recommend the seven-day Machame route: it is very scenic and follows the “climb high, sleep low” principle that helps with acclimatisation.'],
                ],
                'meta_title' => 'Climb Mount Kilimanjaro',
                'meta_description' => 'Climb Mount Kilimanjaro with an experienced Tanzanian crew: Machame and Marangu routes, safety checks every day and the summit at sunrise.',
            ],
            'zanzibar' => [
                'name' => 'Zanzibar',
                'is_featured' => true,
                'latitude' => -6.1659, 'longitude' => 39.2026,
                'tagline' => 'White sand, turquoise water and the spice-scented streets of Stone Town.',
                'best_time_to_visit' => 'June to October and December to February',
                'key_facts' => [
                    ['label' => 'Flight from Arusha', 'value' => 'About 1.5 hours'],
                    ['label' => 'Best for', 'value' => 'Beach after safari'],
                    ['label' => 'Stone Town', 'value' => 'UNESCO World Heritage'],
                    ['label' => 'Ideal stay', 'value' => '4 to 7 nights'],
                ],
                'description' => '<p>After the dust of the safari, nothing beats Zanzibar. The island’s east coast has powder-white beaches and warm, shallow lagoons, while the north has the best swimming at every tide.</p><h2>Stone Town</h2><p>The old town is a maze of narrow streets, carved wooden doors, markets and rooftop cafés, shaped by centuries of Swahili, Arab, Indian and European influences. A guided walk brings its history to life.</p><h2>Things to Do</h2><p>Snorkel at Mnemba Atoll, sail on a traditional dhow at sunset, visit a spice farm, meet the red colobus monkeys of Jozani Forest or simply relax by the ocean.</p>',
                'highlights' => '<ul><li><strong>Beaches</strong>Nungwi, Kendwa, Paje and Matemwe, each with its own character.</li><li><strong>Stone Town</strong>History, markets and sunset on the waterfront.</li><li><strong>Spice tours</strong>Cloves, nutmeg, cinnamon and vanilla straight from the farm.</li></ul>',
                'faqs' => [
                    ['question' => 'How do I get from the safari to Zanzibar?', 'answer' => 'Scheduled flights connect Arusha and the Serengeti airstrips with Zanzibar in about one and a half hours. We book the flight and the transfer to your hotel.'],
                ],
                'meta_title' => 'Zanzibar Beach Holidays',
                'meta_description' => 'Zanzibar beach holidays and safari extensions: white sand, Stone Town, spice tours and snorkelling, arranged by our Tanzanian team.',
            ],
            'nyerere-national-park' => [
                'name' => 'Nyerere National Park',
                'latitude' => -7.7500, 'longitude' => 38.0000,
                'tagline' => 'Wild southern Tanzania: boat safaris on the Rufiji River, far from the crowds.',
                'best_time_to_visit' => 'June to October',
                'key_facts' => [
                    ['label' => 'Size', 'value' => 'About 30,000 km²'],
                    ['label' => 'Best for', 'value' => 'Boat & walking safaris'],
                    ['label' => 'Formerly', 'value' => 'Selous Game Reserve'],
                    ['label' => 'Access', 'value' => 'Flight from Dar es Salaam or Zanzibar'],
                ],
                'description' => '<p>Once part of the Selous Game Reserve, Nyerere is one of the largest protected areas in Africa. The Rufiji River and its lakes are the heart of the park, and exploring them by boat among hippos, crocodiles and elephants coming down to drink is unforgettable.</p><p>It is also one of the best places in Africa to see African wild dogs, and walking safaris and fly camping are possible. Short flights from Zanzibar make it an easy addition to a beach holiday.</p>',
                'highlights' => '<ul><li><strong>Boat safaris</strong>Hippos, crocodiles and birds along the Rufiji River.</li><li><strong>Wild dogs</strong>One of the strongholds of this rare predator.</li><li><strong>True wilderness</strong>Very few vehicles and huge, untouched landscapes.</li></ul>',
                'faqs' => [],
                'meta_title' => 'Nyerere National Park (Selous) Safari',
                'meta_description' => 'Fly-in safaris to Nyerere National Park, the former Selous: boat safaris on the Rufiji River, wild dogs and true wilderness.',
            ],
            'gombe-stream-national-park' => [
                'name' => 'Gombe Stream National Park',
                'latitude' => -4.6667, 'longitude' => 29.6333,
                'tagline' => 'Trek with wild chimpanzees in the forests above Lake Tanganyika.',
                'best_time_to_visit' => 'July to October',
                'key_facts' => [
                    ['label' => 'Size', 'value' => '35 km²'],
                    ['label' => 'Best for', 'value' => 'Chimpanzee trekking'],
                    ['label' => 'Access', 'value' => 'Flight to Kigoma, then boat'],
                    ['label' => 'Ideal stay', 'value' => '2 to 3 nights'],
                ],
                'description' => '<p>Tanzania’s smallest national park is famous for the chimpanzee research that began here in 1960. Steep forested valleys run down to the clear water of Lake Tanganyika, and trekking with the chimpanzee families that live here is a remarkable experience.</p><p>Gombe is reached by flight to Kigoma and a boat ride along the lake shore, and combines well with a northern safari or a trip to Mahale.</p>',
                'highlights' => '<ul><li><strong>Chimpanzee trekking</strong>Spend an hour with a habituated chimp family.</li><li><strong>Lake Tanganyika</strong>Swim in one of the deepest and oldest lakes in the world.</li></ul>',
                'faqs' => [],
                'meta_title' => 'Gombe Stream Chimpanzee Trekking',
                'meta_description' => 'Chimpanzee trekking in Gombe Stream National Park on the shores of Lake Tanganyika, arranged by Serengeti Kingdom Adventures.',
            ],
            'materuni-waterfalls' => [
                'name' => 'Materuni Waterfalls',
                'latitude' => -3.2700, 'longitude' => 37.4000,
                'tagline' => 'A rainforest waterfall and a Chagga coffee tour on the slopes of Kilimanjaro.',
                'best_time_to_visit' => 'All year',
                'key_facts' => [
                    ['label' => 'Waterfall height', 'value' => 'About 80 m'],
                    ['label' => 'Best for', 'value' => 'Day trip & coffee tour'],
                    ['label' => 'From Moshi', 'value' => 'About 40 minutes'],
                ],
                'description' => '<p>The village of Materuni sits high on the lower slopes of Kilimanjaro, surrounded by banana and coffee farms. A walk through the farms and forest leads to a beautiful waterfall where you can swim in the cool pool below.</p><p>Back in the village, a local Chagga family shows you how coffee is grown, roasted and ground by hand, and you drink the result. It is a perfect day before or after a Kilimanjaro climb.</p>',
                'highlights' => '<ul><li><strong>The waterfall</strong>An 80-metre fall in lush rainforest.</li><li><strong>Coffee experience</strong>From bean to cup with a Chagga family.</li></ul>',
                'faqs' => [],
                'meta_title' => 'Materuni Waterfalls & Coffee Tour',
                'meta_description' => 'Day trip to the Materuni Waterfalls and a Chagga coffee tour on the slopes of Kilimanjaro, near Moshi.',
            ],
            'udzungwa-mountains-national-park' => [
                'name' => 'Udzungwa Mountains National Park',
                'latitude' => -7.8333, 'longitude' => 36.8333,
                'tagline' => 'Rainforest hikes, waterfalls and rare primates in Tanzania’s “Galápagos of Africa”.',
                'best_time_to_visit' => 'June to October',
                'key_facts' => [
                    ['label' => 'Best for', 'value' => 'Hiking & primates'],
                    ['label' => 'Highlight', 'value' => 'Sanje Waterfalls'],
                ],
                'description' => '<p>The Udzungwa Mountains are part of the ancient Eastern Arc range, and their forests are home to plants and animals found nowhere else, including the Udzungwa red colobus and the Sanje mangabey. There are no roads inside the park: everything is explored on foot, from short walks to the Sanje Waterfalls to multi-day treks.</p>',
                'highlights' => '<ul><li><strong>Sanje Waterfalls</strong>A beautiful hike to a 170-metre waterfall.</li><li><strong>Endemic primates</strong>Monkeys found nowhere else on Earth.</li></ul>',
                'faqs' => [],
                'meta_title' => 'Udzungwa Mountains National Park',
                'meta_description' => 'Hiking in the Udzungwa Mountains National Park: rainforest, the Sanje Waterfalls and rare primates in southern Tanzania.',
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected function tourData(): array
    {
        $day = fn (int $number, string $title, string $description, ?string $camp = null) => array_filter([
            'day' => $number, 'title' => $title, 'description' => '<p>'.$description.'</p>', 'camp' => $camp,
        ]);

        return [
            '3-day-tarangire-and-ngorongoro-safari' => [
                'name' => '3-Day Tarangire & Ngorongoro Crater Safari',
                'type' => 'safari',
                'duration_days' => 3,
                'is_featured' => true,
                'categories' => ['Wildlife Safaris'],
                'stops' => ['tarangire-national-park', 'lake-manyara-national-park', 'ngorongoro-crater'],
                'images' => ['tarangire-national-park/tarangire-national-park-03.jpg', 'tarangire-national-park/tarangire-national-park-04.jpg', 'lake-manyara-national-park/lake-manyara-national-park-02.jpg', 'ngorongoro-crater/ngorongoro-crater-05.jpg'],
                'overview' => '<p>A short safari that packs in three of northern Tanzania’s best parks: the elephants and baobabs of Tarangire, the forest and flamingos of Lake Manyara, and a full morning on the floor of the Ngorongoro Crater. Perfect if you have only a few days, or as a warm-up before Kilimanjaro or Zanzibar.</p>',
                'itinerary' => [
                    $day(1, 'Arusha to Tarangire National Park', 'We pick you up from your hotel in Arusha and drive about two hours to Tarangire. Spend the day on game drives among the baobabs and elephant herds, with a picnic lunch in the park.', 'Lodge near Tarangire'),
                    $day(2, 'Lake Manyara National Park', 'Morning game drive in Lake Manyara, looking for tree-climbing lions, baboons and the birds of the lake shore, then continue up into the cool highlands of Karatu.', 'Lodge in Karatu'),
                    $day(3, 'Ngorongoro Crater and return to Arusha', 'Descend early into the Ngorongoro Crater for a game drive among lions, buffalo, hippos and, with luck, black rhino. Picnic lunch by a hippo pool, then drive back to Arusha in the late afternoon.'),
                ],
                'meta_description' => 'A 3-day private safari to Tarangire, Lake Manyara and the Ngorongoro Crater from Arusha, with your own guide and 4x4 vehicle.',
            ],
            '4-day-serengeti-and-ngorongoro-safari' => [
                'name' => '4-Day Serengeti & Ngorongoro Safari',
                'type' => 'safari',
                'duration_days' => 4,
                'is_featured' => true,
                'categories' => ['Wildlife Safaris'],
                'stops' => ['tarangire-national-park', 'serengeti-national-park', 'ngorongoro-crater'],
                'images' => ['serengeti-national-park/serengeti-national-park-05.jpg', 'serengeti-national-park/serengeti-national-park-11.jpg', 'ngorongoro-crater/ngorongoro-crater-04.jpg', 'tarangire-national-park/tarangire-national-park-06.jpg'],
                'overview' => '<p>The classic short safari: a day among Tarangire’s elephants, two days on the endless plains of the Serengeti and a final morning in the Ngorongoro Crater. Four days that show you the very best of northern Tanzania.</p>',
                'itinerary' => [
                    $day(1, 'Arusha to Tarangire National Park', 'Leave Arusha after breakfast for a full day of game drives in Tarangire, famous for its elephants and giant baobab trees.', 'Lodge in Karatu'),
                    $day(2, 'Into the Serengeti', 'Drive past the Ngorongoro highlands and down onto the Serengeti plains, game viewing on the way to your camp in the central Serengeti.', 'Tented camp, central Serengeti'),
                    $day(3, 'Full day in the Serengeti', 'Morning and afternoon game drives around Seronera, one of the best areas in Africa for lions, leopards and cheetahs. Optional sunrise balloon flight.', 'Tented camp, central Serengeti'),
                    $day(4, 'Ngorongoro Crater and return to Arusha', 'Early start for the Ngorongoro Crater, game drive on the crater floor, then return to Arusha by early evening.'),
                ],
                'meta_description' => 'A 4-day private Tanzania safari to Tarangire, the Serengeti and the Ngorongoro Crater with an experienced local guide.',
            ],
            '6-day-great-migration-safari' => [
                'name' => '6-Day Great Migration Safari',
                'type' => 'safari',
                'duration_days' => 6,
                'is_featured' => true,
                'is_new' => true,
                'categories' => ['Wildlife Safaris', 'Great Migration'],
                'stops' => ['tarangire-national-park', 'serengeti-national-park', 'ngorongoro-crater'],
                'images' => ['great-migration/great-migration-01.jpg', 'migration-crossing/migration-crossing-01.jpg', 'great-migration/great-migration-02.jpg', 'serengeti-national-park/serengeti-national-park-12.jpg'],
                'overview' => '<p>Follow the herds. This safari places you where the Great Migration is during your travel month: the southern plains and Ndutu for the calving season (January to March), the central and western Serengeti (April to June), or the northern Serengeti for the Mara River crossings (July to October). Three nights in the Serengeti give you time to find the action.</p>',
                'itinerary' => [
                    $day(1, 'Arrival in Arusha', 'Meet our team at Kilimanjaro International Airport and transfer to your hotel in Arusha for a safari briefing.', 'Hotel in Arusha'),
                    $day(2, 'Tarangire National Park', 'Full day among the elephants and baobabs of Tarangire.', 'Lodge in Karatu'),
                    $day(3, 'To the migration', 'Drive into the Serengeti towards the herds. Depending on the month, we head south to Ndutu, west to the Grumeti or north towards the Mara River.', 'Migration camp'),
                    $day(4, 'With the herds', 'A full day following the wildebeest and zebras, and the lions, cheetahs and hyenas that follow them.', 'Migration camp'),
                    $day(5, 'Serengeti game drives', 'Another day on the plains, waiting at the river for a crossing or watching newborn calves take their first steps.', 'Lodge on the Ngorongoro rim'),
                    $day(6, 'Ngorongoro Crater and return to Arusha', 'Morning on the crater floor, then return to Arusha or connect to a flight to Zanzibar.'),
                ],
                'meta_description' => 'A 6-day Great Migration safari in the Serengeti, timed to the calving season or the Mara River crossings, with Tarangire and Ngorongoro.',
            ],
            '7-day-northern-circuit-safari' => [
                'name' => '7-Day Northern Circuit Safari',
                'type' => 'safari',
                'duration_days' => 7,
                'is_featured' => true,
                'categories' => ['Wildlife Safaris'],
                'stops' => ['arusha-national-park', 'tarangire-national-park', 'lake-manyara-national-park', 'serengeti-national-park', 'ngorongoro-crater'],
                'images' => ['serengeti-national-park/serengeti-national-park-02.jpg', 'tarangire-national-park/tarangire-national-park-01.jpg', 'lake-manyara-national-park/lake-manyara-national-park-01.jpg', 'ngorongoro-crater/ngorongoro-crater-06.jpg', 'arusha-national-park/arusha-national-park-02.jpg'],
                'overview' => '<p>The complete northern Tanzania safari at a relaxed pace: Arusha National Park, Tarangire, Lake Manyara, three nights in the Serengeti and the Ngorongoro Crater. Ideal for a first safari, with plenty of time to see the Big Five.</p>',
                'itinerary' => [
                    $day(1, 'Arusha National Park', 'A gentle start with a game drive and optional walking safari in Arusha National Park, beneath Mount Meru.', 'Hotel in Arusha'),
                    $day(2, 'Tarangire National Park', 'Elephants, baobabs and big skies on a full day in Tarangire.', 'Lodge near Tarangire'),
                    $day(3, 'Lake Manyara National Park', 'Forest, flamingos and tree-climbing lions on the shores of Lake Manyara.', 'Lodge in Karatu'),
                    $day(4, 'Into the Serengeti', 'Drive through the Ngorongoro Conservation Area and onto the Serengeti plains.', 'Tented camp, Serengeti'),
                    $day(5, 'Serengeti', 'Full day of game drives with a picnic lunch out on the plains.', 'Tented camp, Serengeti'),
                    $day(6, 'Serengeti to Ngorongoro', 'Morning game drive in the Serengeti, then drive to the crater rim for sunset.', 'Lodge on the Ngorongoro rim'),
                    $day(7, 'Ngorongoro Crater and return to Arusha', 'Game drive on the crater floor, then return to Arusha.'),
                ],
                'meta_description' => 'A 7-day private northern Tanzania safari: Arusha, Tarangire, Lake Manyara, the Serengeti and the Ngorongoro Crater.',
            ],
            '10-day-safari-and-zanzibar-beach' => [
                'name' => '10-Day Safari & Zanzibar Beach Holiday',
                'type' => 'combo',
                'duration_days' => 10,
                'is_featured' => true,
                'categories' => ['Wildlife Safaris', 'Beach Holidays'],
                'stops' => ['tarangire-national-park', 'serengeti-national-park', 'ngorongoro-crater', 'zanzibar:flight'],
                'images' => ['zanzibar/zanzibar-04.jpg', 'serengeti-national-park/serengeti-national-park-09.jpg', 'zanzibar/zanzibar-07.jpg', 'ngorongoro-crater/ngorongoro-crater-03.jpg'],
                'overview' => '<p>Bush and beach in one trip. Five days on safari in Tarangire, the Serengeti and the Ngorongoro Crater, then a short flight to Zanzibar for white sand, warm water and Stone Town.</p>',
                'itinerary' => [
                    $day(1, 'Arrival in Arusha', 'Airport pick-up and transfer to your hotel.', 'Hotel in Arusha'),
                    $day(2, 'Tarangire National Park', 'Full day of game drives in Tarangire.', 'Lodge in Karatu'),
                    $day(3, 'Into the Serengeti', 'Drive to the central Serengeti, game viewing on the way.', 'Tented camp, Serengeti'),
                    $day(4, 'Serengeti', 'Full day on the plains looking for big cats and the migration.', 'Tented camp, Serengeti'),
                    $day(5, 'Ngorongoro Crater', 'Morning game drive on the crater floor.', 'Lodge in Karatu'),
                    $day(6, 'Fly to Zanzibar', 'Transfer to Arusha airport for your flight to Zanzibar and on to your beach hotel.', 'Beach hotel'),
                    $day(7, 'Stone Town and spice tour', 'Guided walk through Stone Town and a visit to a spice farm.', 'Beach hotel'),
                    $day(8, 'Free day on the beach', 'Relax, snorkel or take a sunset dhow cruise.', 'Beach hotel'),
                    $day(9, 'Free day on the beach', 'Optional trip to Mnemba Atoll or Jozani Forest.', 'Beach hotel'),
                    $day(10, 'Departure', 'Transfer to Zanzibar airport for your flight home.'),
                ],
                'meta_description' => 'A 10-day Tanzania safari and Zanzibar beach holiday: Tarangire, the Serengeti and Ngorongoro, then five nights by the ocean.',
            ],
            '7-day-machame-route-kilimanjaro' => [
                'name' => '7-Day Machame Route Kilimanjaro Climb',
                'type' => 'trekking',
                'duration_days' => 7,
                'max_altitude' => 5895,
                'is_featured' => true,
                'categories' => ['Kilimanjaro Climbs'],
                'stops' => ['mount-kilimanjaro'],
                'images' => ['mount-kilimanjaro/mount-kilimanjaro-02.jpg', 'mount-kilimanjaro/mount-kilimanjaro-04.jpg', 'mount-kilimanjaro/mount-kilimanjaro-05.jpg', 'mount-kilimanjaro/mount-kilimanjaro-09.jpg', 'mount-kilimanjaro/mount-kilimanjaro-07.jpg'],
                'overview' => '<p>The “Whiskey Route” is the most popular way up Kilimanjaro, and for good reason: it climbs through rainforest, moorland and alpine desert with superb views, and its “climb high, sleep low” profile gives your body time to adjust to the altitude. Seven days gives you a good chance of reaching Uhuru Peak.</p>',
                'fitness_requirements' => ['No technical climbing experience needed', 'Comfortable walking 6 to 8 hours a day', 'Regular hiking, running or cycling in the months before the climb'],
                'itinerary' => [
                    array_merge($day(1, 'Machame Gate to Machame Camp', 'Walk through dense rainforest, home to colobus monkeys, to the first camp.', 'Machame Camp'), ['altitude' => '2,835 m', 'hours' => '5–7']),
                    array_merge($day(2, 'Machame Camp to Shira Camp', 'Leave the forest behind and climb onto the Shira Plateau with views of the summit.', 'Shira Camp'), ['altitude' => '3,750 m', 'hours' => '4–6']),
                    array_merge($day(3, 'Shira Camp to Lava Tower and Barranco Camp', 'Climb high to the Lava Tower to acclimatise, then descend to Barranco Camp.', 'Barranco Camp'), ['altitude' => '3,900 m', 'hours' => '6–8']),
                    array_merge($day(4, 'Barranco Camp to Karanga Camp', 'Scramble up the Barranco Wall, then cross valleys to Karanga Camp.', 'Karanga Camp'), ['altitude' => '3,995 m', 'hours' => '4–5']),
                    array_merge($day(5, 'Karanga Camp to Barafu Camp', 'A short climb to base camp. Rest, eat and prepare for the summit night.', 'Barafu Camp'), ['altitude' => '4,673 m', 'hours' => '4–5']),
                    array_merge($day(6, 'Summit day: Uhuru Peak and down to Mweka Camp', 'Start around midnight, reach Stella Point at dawn and Uhuru Peak, the Roof of Africa, then descend to Mweka Camp.', 'Mweka Camp'), ['altitude' => '5,895 m', 'hours' => '12–15']),
                    array_merge($day(7, 'Mweka Camp to Mweka Gate', 'Walk down through the rainforest to the gate, collect your certificate and celebrate.'), ['altitude' => '1,640 m', 'hours' => '3–4']),
                ],
                'meta_description' => 'Climb Kilimanjaro on the 7-day Machame route with a professional Tanzanian mountain crew, daily health checks and the summit at sunrise.',
            ],
            '6-day-marangu-route-kilimanjaro' => [
                'name' => '6-Day Marangu Route Kilimanjaro Climb',
                'type' => 'trekking',
                'duration_days' => 6,
                'max_altitude' => 5895,
                'categories' => ['Kilimanjaro Climbs'],
                'stops' => ['mount-kilimanjaro'],
                'images' => ['mount-kilimanjaro/mount-kilimanjaro-11.jpg', 'mount-kilimanjaro/mount-kilimanjaro-10.jpg', 'mount-kilimanjaro/mount-kilimanjaro-06.jpg', 'mount-kilimanjaro/mount-kilimanjaro-12.jpg'],
                'overview' => '<p>The Marangu route is the only route on Kilimanjaro with huts instead of tents. Its gentle gradient and an extra acclimatisation day at Horombo make it a comfortable choice, especially in the rainy months.</p>',
                'fitness_requirements' => ['A good level of general fitness', 'Long practice hikes before the climb', 'Ready for a long, cold summit night'],
                'itinerary' => [
                    array_merge($day(1, 'Marangu Gate to Mandara Hut', 'A gentle walk through the rainforest.', 'Mandara Hut'), ['altitude' => '2,720 m']),
                    array_merge($day(2, 'Mandara Hut to Horombo Hut', 'Climb into the moorland with views of Kibo and Mawenzi.', 'Horombo Hut'), ['altitude' => '3,720 m']),
                    array_merge($day(3, 'Acclimatisation day at Horombo', 'Walk up towards the Zebra Rocks and back to help your body adjust.', 'Horombo Hut'), ['altitude' => '3,720 m']),
                    array_merge($day(4, 'Horombo Hut to Kibo Hut', 'Cross the alpine desert of the Saddle to Kibo Hut.', 'Kibo Hut'), ['altitude' => '4,703 m']),
                    array_merge($day(5, 'Summit day: Uhuru Peak and down to Horombo', 'Climb through the night to Gilman’s Point and Uhuru Peak, then descend to Horombo.', 'Horombo Hut'), ['altitude' => '5,895 m']),
                    array_merge($day(6, 'Horombo Hut to Marangu Gate', 'Descend to the gate and transfer back to your hotel.'), ['altitude' => '1,860 m']),
                ],
                'meta_description' => 'Climb Kilimanjaro on the 6-day Marangu route, the only route with huts, with an acclimatisation day at Horombo.',
            ],
            '5-day-zanzibar-beach-and-stone-town' => [
                'name' => '5-Day Zanzibar Beach & Stone Town',
                'type' => 'zanzibar',
                'duration_days' => 5,
                'categories' => ['Beach Holidays'],
                'stops' => ['zanzibar:flight'],
                'images' => ['zanzibar/zanzibar-09.jpg', 'zanzibar/zanzibar-10.jpg', 'zanzibar/zanzibar-06.jpg', 'zanzibar/zanzibar-12.jpg'],
                'overview' => '<p>A relaxed island break: a night in historic Stone Town, a spice farm tour, then three nights on the beach. On its own or after a safari or Kilimanjaro climb.</p>',
                'itinerary' => [
                    $day(1, 'Arrival in Zanzibar', 'Meet our driver at the airport and transfer to your hotel in Stone Town. Sunset on the waterfront.', 'Hotel in Stone Town'),
                    $day(2, 'Stone Town and spice tour', 'Guided walk through the old town, then a spice farm visit before driving to the beach.', 'Beach hotel'),
                    $day(3, 'Beach day', 'Swim, relax or join an optional snorkelling trip.', 'Beach hotel'),
                    $day(4, 'Beach day', 'Optional sunset dhow cruise or a visit to Jozani Forest.', 'Beach hotel'),
                    $day(5, 'Departure', 'Transfer to the airport for your flight.'),
                ],
                'meta_description' => 'A 5-day Zanzibar holiday: Stone Town, a spice farm tour and three nights on a white-sand beach.',
            ],
            '3-day-nyerere-fly-in-safari' => [
                'name' => '3-Day Nyerere Fly-In Safari from Zanzibar',
                'type' => 'safari',
                'duration_days' => 3,
                'categories' => ['Wildlife Safaris'],
                'stops' => ['nyerere-national-park:flight'],
                'images' => ['nyerere-national-park/nyerere-national-park-02.jpg', 'nyerere-national-park/nyerere-national-park-04.jpg', 'nyerere-national-park/nyerere-national-park-03.jpg', 'nyerere-national-park/nyerere-national-park-06.jpg'],
                'overview' => '<p>Fly from Zanzibar or Dar es Salaam into the wild heart of southern Tanzania for game drives, a boat safari on the Rufiji River and a guided walk.</p>',
                'itinerary' => [
                    $day(1, 'Fly to Nyerere National Park', 'Morning flight to the park, lunch at camp and an afternoon game drive.', 'Tented camp'),
                    $day(2, 'Boat and walking safari', 'Boat safari among hippos and crocodiles, and a guided bush walk.', 'Tented camp'),
                    $day(3, 'Game drive and return flight', 'Early game drive, then fly back to Zanzibar or Dar es Salaam.'),
                ],
                'meta_description' => 'A 3-day fly-in safari to Nyerere National Park (Selous) from Zanzibar: game drives, a Rufiji River boat safari and a bush walk.',
            ],
            'arusha-national-park-day-trip' => [
                'name' => 'Arusha National Park Day Trip',
                'type' => 'safari',
                'duration_days' => 1,
                'categories' => ['Day Trips'],
                'stops' => ['arusha-national-park'],
                'images' => ['arusha-national-park/arusha-national-park-01.jpg', 'arusha-national-park/arusha-national-park-03.jpg', 'arusha-national-park/arusha-national-park-05.jpg'],
                'overview' => '<p>A day among giraffes, colobus monkeys and flamingos beneath Mount Meru, with an optional walking safari or canoe trip. Ideal on your first or last day in Arusha.</p>',
                'itinerary' => [
                    $day(1, 'Arusha National Park', 'Pick-up from your hotel, game drive to the Ngurdoto Crater and Momella Lakes, picnic lunch and an optional walk with a ranger. Back in Arusha by late afternoon.'),
                ],
                'meta_description' => 'Arusha National Park day trip: game drive, walking safari and the Momella Lakes beneath Mount Meru.',
            ],
            'materuni-waterfalls-and-coffee-tour' => [
                'name' => 'Materuni Waterfalls & Coffee Tour',
                'type' => 'safari',
                'duration_days' => 1,
                'categories' => ['Day Trips'],
                'stops' => ['materuni-waterfalls'],
                'images' => ['materuni-waterfalls/materuni-waterfalls-01.jpg', 'materuni-waterfalls/materuni-waterfalls-02.jpg', 'materuni-waterfalls/materuni-waterfalls-03.jpg', 'materuni-waterfalls/materuni-waterfalls-04.jpg'],
                'overview' => '<p>Hike through farms and rainforest to the Materuni waterfall on the slopes of Kilimanjaro, then learn to roast and grind coffee with a local Chagga family.</p>',
                'itinerary' => [
                    $day(1, 'Materuni village', 'Drive from Moshi or Arusha to Materuni, walk to the waterfall for a swim, enjoy a local lunch and finish with the coffee experience.'),
                ],
                'meta_description' => 'A day trip to the Materuni Waterfalls with a Chagga coffee tour on the slopes of Kilimanjaro.',
            ],
        ];
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: string}> slug => [title, body, meta description]
     */
    protected function pageData(): array
    {
        $faq = fn (string $question, string $answer) => '<details><summary>'.$question.'</summary><p>'.$answer.'</p></details>';

        return [
            'about-us' => ['About Us', '<p>Serengeti Kingdom Adventures is a Tanzanian safari company based in Arusha, planning private safaris, Kilimanjaro climbs and Zanzibar holidays for travellers from around the world.</p>', 'Meet Serengeti Kingdom Adventures, a Tanzanian safari company in Arusha planning private safaris, Kilimanjaro climbs and Zanzibar holidays.'],
            'contact-us' => ['Contact Us', '<p>Tell us about the trip you have in mind and our team in Arusha will reply within 24 hours.</p>', 'Contact Serengeti Kingdom Adventures in Arusha, Tanzania, by phone, WhatsApp or email to plan your safari, Kilimanjaro climb or Zanzibar holiday.'],
            'great-migration-safari-in-tanzania' => ['Great Migration Safari in Tanzania', '<p>Follow the wildebeest and zebra herds across the Serengeti, month by month.</p>', 'Plan a Great Migration safari in the Serengeti: the calving season, the Mara River crossings and where the herds are each month.'],
            'tanzania-safari-experiences' => ['Tanzania Safari Experiences', '<p>Balloon flights, walking safaris, cultural visits and more: the experiences that make a Tanzania safari unforgettable.</p>', 'Tanzania safari experiences: hot-air balloon flights over the Serengeti, walking safaris, Maasai culture and private game drives.'],
            'about-zanzibar' => ['About Zanzibar', '<p>White sand, turquoise water and the history of Stone Town: everything to know about Zanzibar.</p>', 'Zanzibar travel guide: beaches, Stone Town, spice farms, snorkelling and how to combine Zanzibar with a Tanzania safari.'],
            'practical-information' => ['Practical Information', '<p>Everything you need to know before your Tanzania safari.</p>', 'Practical information for your Tanzania trip: visas, health, money, packing and the best time to visit.'],
            'frequently-asked-questions' => ['Frequently Asked Questions', '<p>Answers to the questions our guests ask most. If yours is not here, just ask us.</p>'
                .'<h2>Booking & Prices</h2>'
                .$faq('How do I book a safari?', 'Send us your dates, the number of travellers and what you would like to see through the Plan Your Safari form, WhatsApp or email. We will send a proposed itinerary and a clear quote, and adjust it until it is right for you. A deposit confirms the booking.')
                .$faq('Are your safaris private?', 'Yes. Every safari has its own vehicle and guide just for your group, so you can travel at your own pace.')
                .$faq('What is included in the price?', 'Our safari prices include the vehicle and guide, park fees, accommodation and meals as listed, drinking water and airport transfers. Each quote lists exactly what is and is not included.')
                .'<h2>On Safari</h2>'
                .$faq('What vehicle will we use?', 'A 4x4 safari vehicle with a pop-up roof for game viewing and photography, a window seat for every guest, and a cool box with drinking water.')
                .$faq('Is it safe?', 'Tanzania is one of the most visited safari countries in Africa. Our guides are experienced and follow park rules at all times, and we stay in touch with you throughout your trip.')
                .$faq('Can children come on safari?', 'Yes, families are very welcome. We choose child-friendly lodges, shorter drives and activities that keep younger travellers interested.')
                .'<h2>Travel & Health</h2>'
                .$faq('Do I need a visa for Tanzania?', 'Most visitors need a visa, which can be applied for online before you travel. Check the requirements for your nationality well in advance.')
                .$faq('Do I need vaccinations?', 'A yellow fever certificate is required if you arrive from, or have transited through, a country with a risk of yellow fever. Malaria prophylaxis is recommended. Please ask your doctor or travel clinic for advice.')
                .$faq('When is the best time to visit?', 'June to October is the dry season, with the easiest game viewing. January to March is the calving season in the southern Serengeti. The long rains in April and May bring green landscapes and lower prices.'),
                'Answers to common questions about booking a Tanzania safari with Serengeti Kingdom Adventures: prices, vehicles, safety, visas and health.'],
            'best-time-to-visit-and-weather' => ['Best Time to Visit Tanzania', '<p>Tanzania is a year-round destination, but each season has something different to offer.</p><h2>The Dry Season: June to October</h2><p>The best months for general game viewing. Vegetation is thin, animals gather around rivers and waterholes, and the Great Migration reaches the northern Serengeti and the Mara River. Days are warm and sunny; early mornings can be cold.</p><h2>The Short Rains: November and December</h2><p>Short afternoon showers return and the landscape turns green. The migration moves south and the parks are quieter.</p><h2>Calving Season: January to March</h2><p>The herds gather on the short-grass plains of the southern Serengeti and Ndutu, where hundreds of thousands of calves are born, attracting lions, cheetahs and hyenas. A wonderful time for a safari.</p><h2>The Long Rains: April and May</h2><p>The wettest months, with lush scenery, few visitors and the lowest prices. Some lodges close, but game viewing can still be very good.</p><h2>Kilimanjaro and Zanzibar</h2><p>The best months to climb Kilimanjaro are January to mid-March and June to October. Zanzibar is lovely most of the year, with the driest weather from June to October and December to February.</p>', 'When to visit Tanzania: the dry season, the calving season, the rains and the best months for Kilimanjaro and Zanzibar.'],
            'visa-and-entry-requirements' => ['Visa and Entry Requirements', '<p>Most visitors to Tanzania need a visa. Rules change, so always check the latest requirements for your nationality before you travel.</p><h2>Tanzania Visa</h2><p>Visas can be applied for online through the official Tanzania Immigration e-visa website before you travel. Apply well in advance, as processing can take several days.</p><h2>Passport</h2><p>Your passport should be valid for at least six months after you arrive and have at least two blank pages.</p><h2>Yellow Fever</h2><p>A yellow fever vaccination certificate may be required if you arrive from, or have transited through, a country with a risk of yellow fever transmission.</p>', 'Tanzania visa and entry requirements: e-visas, passport validity and yellow fever certificates.'],
            'health-vaccinations-and-yellow-fever' => ['Health and Vaccinations', '<p>Please speak to your doctor or a travel clinic about six to eight weeks before you travel.</p><h2>Malaria</h2><p>Malaria is present in much of Tanzania. Antimalarial medication is recommended; use insect repellent and cover up in the evenings.</p><h2>Vaccinations</h2><p>Routine vaccinations should be up to date. Your doctor may also recommend hepatitis A, typhoid and others. A yellow fever certificate may be required depending on your travel route.</p><h2>Altitude</h2><p>The Ngorongoro rim is around 2,300 metres and Kilimanjaro reaches 5,895 metres. On a climb, our guides check your oxygen levels and wellbeing every day.</p>', 'Health advice for a Tanzania safari: malaria, vaccinations, yellow fever and altitude on Kilimanjaro.'],
            'money-and-tipping' => ['Money and Tipping', '<p>The local currency is the Tanzanian shilling, and US dollars are widely accepted in tourist areas.</p><h2>Cash and Cards</h2><p>Bring US dollar notes printed after 2009, as older notes are often refused. Credit cards are accepted at most lodges, sometimes with a fee. ATMs are available in Arusha, Moshi and Zanzibar.</p><h2>Tipping</h2><p>Tipping is not compulsory but is greatly appreciated by guides, porters and lodge staff. We are happy to give you current guidelines with your booking.</p>', 'Money in Tanzania: shillings and US dollars, cards, ATMs and tipping guidelines on safari and Kilimanjaro.'],
            'packing-and-luggage' => ['Packing and Luggage', '<p>Pack light and in a soft bag: space in safari vehicles and small planes is limited.</p><h2>What to Pack</h2><p>Neutral-coloured clothing in layers, a warm fleece for early mornings, a sun hat, sunglasses, sunscreen, insect repellent, comfortable shoes, a camera with spare batteries and binoculars.</p><h2>Luggage Limits</h2><p>Light aircraft to the parks usually allow 15 kg per person, including hand luggage, in soft bags.</p><h2>Power</h2><p>Tanzania uses British-style three-pin plugs (type G) at 230 V. Most lodges have charging points; bring a power bank.</p>', 'What to pack for a Tanzania safari: clothing, luggage limits on small planes, plugs and charging.'],
            'terms-conditions' => ['Terms & Conditions', '<p>These terms apply to all safaris, climbs and holidays booked with Serengeti Kingdom Adventures. Please read them before you confirm your booking.</p><h2>Bookings and Deposits</h2><p>A booking is confirmed when we receive your deposit, as stated on your invoice. The balance is due before your arrival, on the date shown on your invoice.</p><h2>Prices</h2><p>Prices are quoted in US dollars per person. Park fees and taxes set by the government may change, and any change will be passed on at cost.</p><h2>Cancellations</h2><p>Cancellations must be made in writing. Cancellation charges depend on how close to departure you cancel and on the conditions of the lodges and airlines booked; they are set out on your invoice.</p><h2>Changes</h2><p>We will always try to run your trip as booked. If weather, road conditions or circumstances beyond our control make a change necessary, we will offer the best possible alternative.</p><h2>Insurance</h2><p>Comprehensive travel insurance, including medical evacuation and cancellation cover, is required for all travellers.</p><h2>Responsibility</h2><p>Safaris and climbs involve activities with natural risks. Please follow the instructions of your guide at all times.</p>', 'Booking terms and conditions for safaris, Kilimanjaro climbs and Zanzibar holidays with Serengeti Kingdom Adventures.'],
            'privacy-policy' => ['Privacy Policy', '<p>This policy explains how Serengeti Kingdom Adventures collects and uses your personal information.</p><h2>What We Collect</h2><p>When you send an enquiry, book a trip or subscribe to our newsletter, we collect the details you give us, such as your name, email address, phone number, travel dates and preferences.</p><h2>How We Use It</h2><p>We use your information to answer your enquiry, plan and run your trip, and, if you agreed, send you our newsletter. We share only what is needed with the lodges, airlines and parks that make up your trip.</p><h2>Cookies</h2><p>Our website uses essential cookies, and analytics cookies only with your consent. You can change your choice at any time with the Cookie settings link at the bottom of every page.</p><h2>Your Rights</h2><p>You can ask to see, correct or delete your personal information, or unsubscribe from our emails at any time, by contacting info@serengetikingdomadventures.com.</p>', 'How Serengeti Kingdom Adventures collects, uses and protects your personal information.'],
        ];
    }
}
