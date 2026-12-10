<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\EditsLocalizedSettings;
use App\Filament\Support\MediaField;
use App\Models\Setting;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageHomepage extends Page
{
    use EditsLocalizedSettings;

    protected string $view = 'filament.pages.manage-homepage';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Homepage';

    protected static ?int $navigationSort = 1;

    public ?array $data = [];

    public Setting $brandingSetting;

    protected static array $settingKeys = [
        'home_hero_heading',
        'home_hero_subheading',
        'home_hero_subtext',
        'home_intro_heading',
        'home_intro_paragraph_1',
        'home_intro_paragraph_2',
        'home_intro_paragraph_3',
        'home_journeys_eyebrow',
        'home_journeys_heading',
        'home_journeys_description',
        'home_feature_1_title',
        'home_feature_1_text',
        'home_feature_2_title',
        'home_feature_2_text',
        'home_feature_3_title',
        'home_feature_3_text',
        'home_midcta_title',
        'home_midcta_text',
        'home_impact_eyebrow',
        'home_impact_title',
        'home_impact_text',
        'home_hero_button_primary',
        'home_hero_button_secondary',
        'home_intro_eyebrow',
        'home_intro_button',
        'home_destinations_eyebrow',
        'home_destinations_heading',
        'home_destinations_button',
        'home_ways_eyebrow',
        'home_ways_heading',
        'home_ways_text',
        'home_way_safari_title',
        'home_way_safari_text',
        'home_way_trekking_title',
        'home_way_trekking_text',
        'home_way_zanzibar_title',
        'home_way_zanzibar_text',
        'home_ways_button',
        'home_journeys_button_primary',
        'home_journeys_button_secondary',
        'home_why_heading',
        'home_why_text',
        'home_migration_eyebrow',
        'home_migration_heading',
        'home_migration_subheading',
        'home_migration_text',
        'home_migration_1_period',
        'home_migration_1_text',
        'home_migration_2_period',
        'home_migration_2_text',
        'home_migration_3_period',
        'home_migration_3_text',
        'home_migration_4_period',
        'home_migration_4_text',
        'home_migration_button',
        'home_steps_heading',
        'home_step_1_title',
        'home_step_1_text',
        'home_step_2_title',
        'home_step_2_text',
        'home_step_3_title',
        'home_step_3_text',
        'home_expert_heading',
        'home_expert_text',
        'home_expert_button',
        'home_team_eyebrow',
        'home_team_heading',
        'home_team_text',
        'home_team_button',
        'home_impact_button',
        'home_cycling_eyebrow',
        'home_cycling_heading',
        'home_cycling_text',
        'home_cycling_button',
        'home_videos_eyebrow',
        'home_videos_heading',
        'home_videos_text',
        'home_blog_eyebrow',
        'home_blog_heading',
        'home_blog_text',
        'home_blog_button',
        'home_seo_title',
        'home_seo_description',
        'home_seo_keywords',
    ];

    /**
     * Show/hide switches for the homepage sections (the same in every language).
     *
     * @var array<string, string> key => section label
     */
    public const SECTIONS = [
        'home_show_destinations' => 'Destinations mosaic',
        'home_show_ways' => 'Ways to travel',
        'home_show_journeys' => 'Signature Journeys',
        'home_show_cycling' => 'Bike rides',
        'home_show_why' => 'Why Book With Us',
        'home_show_midcta' => 'Mid-page call to action',
        'home_show_migration' => 'Great Migration calendar',
        'home_show_steps' => 'How It Works',
        'home_show_team' => 'Team',
        'home_show_impact' => 'Impact spotlight',
        'home_show_videos' => 'Safari in motion (videos)',
        'home_show_blog' => 'Blog stories',
    ];

    /**
     * Homepage copy in the visitor's language. Text still equal to its default uses the
     * default's interface translation, so untouched text stays translated.
     */
    public static function text(string $key): string
    {
        return (string) Setting::copy($key, static::defaults()[$key] ?? null);
    }

    public static function showsSection(string $key): bool
    {
        return filter_var(Setting::get($key, true), FILTER_VALIDATE_BOOL);
    }

    protected function localizedSettingKeys(): array
    {
        return static::$settingKeys;
    }

    public function mount(): void
    {
        $this->brandingSetting = Setting::branding();
        $this->fillLocalizedSettings();
    }

    public static function defaults(): array
    {
        return [
            'home_hero_heading' => 'Into the Kingdom of the Wild',
            'home_hero_subheading' => 'Serengeti Kingdom Adventures',
            'home_hero_subtext' => 'Private Tanzania safaris, Kilimanjaro climbs and Zanzibar escapes, planned and guided by a local team from Arusha.',
            'home_intro_heading' => 'Where the Lion Still Rules',
            'home_intro_paragraph_1' => 'Serengeti Kingdom Adventures is a Tanzanian safari company based in Arusha, the gateway to the northern parks. We plan private safaris through the Serengeti, the Ngorongoro Crater, Tarangire and Lake Manyara, guided climbs of Mount Kilimanjaro and beach time on Zanzibar.',
            'home_intro_paragraph_2' => 'Our guides grew up with this wildlife. They know where the lions rest in the heat of the day, which river the herds will cross next, and how to find a quiet sighting away from the crowds.',
            'home_intro_paragraph_3' => 'Every trip is private and built around you: your dates, your budget and the animals you most want to see. Choose comfortable lodges or tented camps under the stars, add a hot-air balloon flight over the Serengeti, a day with the Maasai or a walk to the Materuni waterfalls, and finish with a few days on the white sand of Zanzibar.',
            'home_journeys_eyebrow' => 'Popular Safari Itineraries',
            'home_journeys_heading' => 'Kingdom Journeys',
            'home_journeys_description' => 'Our most-requested trips, from a short escape to the Ngorongoro Crater to a full week following the Great Migration. Each one is a starting point: you travel privately with your own guide, and we adjust every day, lodge and activity to suit you.',
            'home_feature_1_title' => 'Private and Tailor-Made',
            'home_feature_1_text' => 'Your own vehicle, your own guide and your own pace. Tell us what matters to you, whether that is big cats, birds, photography, a honeymoon or a family trip with young children, and we plan the route around it.',
            'home_feature_2_title' => 'Local Guides Who Know the Land',
            'home_feature_2_text' => 'We are based in Arusha and our guides are Tanzanian, trained in wildlife, first aid and safe driving. They speak your language, know the parks season by season and take care of every detail on the ground.',
            'home_feature_3_title' => 'Fair Prices, No Surprises',
            'home_feature_3_text' => 'Park fees, accommodation, meals, drinking water and airport transfers are listed clearly in every quote. You book directly with the team that runs your safari, so you always know who to call.',
            'home_midcta_title' => 'Your Kingdom Adventure Starts Here',
            'home_midcta_text' => 'Whether you envision a classic wildlife safari, a luxury private journey, a Mount Kilimanjaro summit, or a Zanzibar beach escape, we will design an itinerary crafted entirely around you.',
            'home_impact_eyebrow' => 'Travel That Changes Lives',
            'home_impact_title' => 'Not Just Yours',
            'home_impact_text' => 'We work with local guides, cooks, drivers and lodges, so the money from your safari stays in the communities that live alongside Tanzania\'s wildlife.',
            'home_hero_button_primary' => 'Begin Your Journey',
            'home_hero_button_secondary' => 'Explore Our Safaris',
            'home_intro_eyebrow' => 'Welcome to the Kingdom',
            'home_intro_button' => 'About Us',
            'home_destinations_eyebrow' => 'Where We Go in Tanzania',
            'home_destinations_heading' => 'Discover Tanzania’s Iconic Destinations',
            'home_destinations_button' => 'View All Destinations',
            'home_ways_eyebrow' => 'Safaris',
            'home_ways_heading' => 'What Kind of Journey Awaits You?',
            'home_ways_text' => 'Game drives on the plains, a climb to the Roof of Africa or warm turquoise water: mix them however you like.',
            'home_way_safari_title' => 'Safari Tours',
            'home_way_safari_text' => 'Private wildlife safaris, from classic circuits to fly-in luxury',
            'home_way_trekking_title' => 'Kilimanjaro Trekking',
            'home_way_trekking_text' => 'Guided climbs to Uhuru Peak, the Roof of Africa',
            'home_way_zanzibar_title' => 'Zanzibar Holidays',
            'home_way_zanzibar_text' => 'White-sand beaches, on their own or after the bush',
            'home_ways_button' => 'Design Your Private Journey',
            'home_journeys_button_primary' => 'View All Tours',
            'home_journeys_button_secondary' => 'Tailor a Journey',
            'home_why_heading' => 'Why Travel With Serengeti Kingdom?',
            'home_why_text' => 'The right safari company makes all the difference. You deal directly with a Tanzanian team that plans your trip, meets you at the airport and drives you through the parks.',
            'home_migration_eyebrow' => 'Plan Around the Herds',
            'home_migration_heading' => 'Great Migration Safari Calendar',
            'home_migration_subheading' => 'Experience the Great Migration',
            'home_migration_text' => 'Follow the movement of over two million wildebeest and zebra across the legendary plains of the Serengeti and the Ngorongoro Conservation Area. Timing is everything on a Great Migration safari — our Tanzania-based specialists track the herds year-round to place you exactly where the action is.',
            'home_migration_1_period' => 'Dec &ndash; Mar',
            'home_migration_1_text' => 'Calving season on the southern plains, with the highest concentration of predators.',
            'home_migration_2_period' => 'Jun &ndash; Aug',
            'home_migration_2_text' => 'The herds push north through the Grumeti and Western Corridor.',
            'home_migration_3_period' => 'Jul &ndash; Oct',
            'home_migration_3_text' => 'Dramatic Mara River crossings in the northern Serengeti.',
            'home_migration_4_period' => 'Nov',
            'home_migration_4_text' => 'The migration turns south again, ready to begin the cycle anew.',
            'home_migration_button' => 'Start Planning',
            'home_steps_heading' => 'How It Works',
            'home_step_1_title' => 'Share Your Dream Safari',
            'home_step_1_text' => 'Tell us where you\'d like to go, what you\'d love to experience, your travel dates, and your preferred style of accommodation.',
            'home_step_2_title' => 'Your Dedicated Safari Expert Designs It',
            'home_step_2_text' => 'One of our Tanzania safari specialists will curate a fully personalized itinerary — carefully selecting parks, lodges, activities, and logistics.',
            'home_step_3_title' => 'Confirm & Start Preparing',
            'home_step_3_text' => 'Once you\'re happy with your itinerary, simply confirm your booking. We\'ll handle every detail while you prepare for your unforgettable adventure.',
            'home_expert_heading' => 'Let’s Plan Your Safari',
            'home_expert_text' => 'Send us your dates and ideas, and a safari expert from Serengeti Kingdom Adventures will reply within 24 hours with a first itinerary and price.',
            'home_expert_button' => 'Enquire Now',
            'home_team_eyebrow' => 'Our Team',
            'home_team_heading' => 'Who You\'ll Travel With',
            'home_team_text' => 'The Arusha team behind every itinerary. Tap a face to read their story.',
            'home_team_button' => 'Meet the Full Team',
            'home_impact_button' => 'Explore Our Impact',
            'home_cycling_eyebrow' => 'New: Guided Bike Rides',
            'home_cycling_heading' => 'See Tanzania by Bike',
            'home_cycling_text' => 'Add a guided bike ride to any safari, Kilimanjaro climb or beach holiday. :price per person, with bikes, helmets and a guide.',
            'home_cycling_button' => 'See All Bike Rides',
            'home_videos_eyebrow' => 'Safari in Motion',
            'home_videos_heading' => 'See Tanzania Through Our Lens',
            'home_videos_text' => 'Moments filmed on safari, from the Serengeti plains to the slopes of Kilimanjaro.',
            'home_blog_eyebrow' => 'Blog',
            'home_blog_heading' => 'Get Inspired',
            'home_blog_text' => 'Let your imagination wander across Tanzania’s breathtaking landscapes — from the endless plains of Serengeti National Park to the dramatic beauty of Ngorongoro Crater and the pristine shores of Zanzibar.',
            'home_blog_button' => 'View All Stories',
            'home_seo_title' => 'Tanzania Safaris, Kilimanjaro Climbs & Zanzibar Holidays',
            'home_seo_description' => 'Private Tanzania safaris to the Serengeti, Ngorongoro Crater and Tarangire, Kilimanjaro climbs and Zanzibar holidays, planned by a local team in Arusha.',
            'home_seo_keywords' => 'Tanzania safari tours, Kilimanjaro trekking, Zanzibar beach holidays, Serengeti safari, Ngorongoro Crater tours, Tanzanian safari operator, tailor-made Tanzania safaris, Tarangire safari, Lake Manyara safari',
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->record($this->brandingSetting)
            ->components([
                Section::make('Sections shown')
                    ->description('Switch homepage sections on or off. Applies to every language.')
                    ->columns(3)
                    ->collapsible()
                    ->components(collect(static::SECTIONS)->map(fn (string $label, string $key) => Toggle::make($key)->label($label))->values()->all()),
                Section::make('Hero')
                    ->description('The full-width photo banner at the top of the homepage.')
                    ->collapsible()
                    ->components([
                        MediaField::make('home_hero', 'Hero Photo'),
                        MediaField::make('home_hero_video', 'Hero Video', heading: 'Hero Video — optional, a short silent clip that plays behind the heading', accept: 'video'),
                        TextInput::make('home_hero_heading')->label('Heading (H1)')->required(fn (): bool => $this->activeLocale === 'en'),
                        TextInput::make('home_hero_subheading')->label('Sub-heading'),
                        Textarea::make('home_hero_subtext')->label('Subtext')->rows(2),
                        TextInput::make('home_hero_button_primary')->label('Main button'),
                        TextInput::make('home_hero_button_secondary')->label('Second button'),
                    ]),
                Section::make('Intro')
                    ->description('The introductory section under the hero, with a photo alongside it.')
                    ->collapsible()
                    ->components([
                        MediaField::make('home_intro', 'Intro Photo'),
                        MediaField::make('home_collage', 'Second Intro Photo', heading: 'Second Intro Photo — the smaller photo overlapping the intro photo'),
                        TextInput::make('home_intro_eyebrow')->label('Eyebrow text'),
                        TextInput::make('home_intro_heading')->label('Heading')->required(fn (): bool => $this->activeLocale === 'en'),
                        Textarea::make('home_intro_paragraph_1')->label('Paragraph 1')->rows(3),
                        Textarea::make('home_intro_paragraph_2')->label('Paragraph 2')->rows(2),
                        Textarea::make('home_intro_paragraph_3')->label('Paragraph 3')->rows(3),
                        TextInput::make('home_intro_button')->label('Button'),
                    ]),
                Section::make('Destinations')
                    ->description('The photo mosaic of destinations (the destinations themselves are managed under Destinations).')
                    ->collapsible()
                    ->collapsed()
                    ->components([
                        TextInput::make('home_destinations_eyebrow')->label('Eyebrow text'),
                        TextInput::make('home_destinations_heading')->label('Heading'),
                        TextInput::make('home_destinations_button')->label('Button'),
                    ]),
                Section::make('Ways to Travel')
                    ->description('The three dark cards: safaris, Kilimanjaro, Zanzibar.')
                    ->collapsible()
                    ->collapsed()
                    ->columns(2)
                    ->components([
                        TextInput::make('home_ways_eyebrow')->label('Eyebrow text'),
                        TextInput::make('home_ways_heading')->label('Heading'),
                        Textarea::make('home_ways_text')->label('Text')->rows(2)->columnSpanFull(),
                        TextInput::make('home_way_safari_title')->label('Safari card title'),
                        TextInput::make('home_way_safari_text')->label('Safari card text'),
                        TextInput::make('home_way_trekking_title')->label('Kilimanjaro card title'),
                        TextInput::make('home_way_trekking_text')->label('Kilimanjaro card text'),
                        TextInput::make('home_way_zanzibar_title')->label('Zanzibar card title'),
                        TextInput::make('home_way_zanzibar_text')->label('Zanzibar card text'),
                        TextInput::make('home_ways_button')->label('Button'),
                        MediaField::make('home_way_safari', 'Safari card photo'),
                        MediaField::make('home_way_trekking', 'Kilimanjaro card photo'),
                        MediaField::make('home_way_zanzibar', 'Zanzibar card photo'),
                    ]),
                Section::make('Signature Journeys')
                    ->description('The featured safari tours section.')
                    ->collapsible()
                    ->collapsed()
                    ->components([
                        TextInput::make('home_journeys_eyebrow')->label('Eyebrow text'),
                        TextInput::make('home_journeys_heading')->label('Heading'),
                        Textarea::make('home_journeys_description')->label('Description')->rows(3),
                        TextInput::make('home_journeys_button_primary')->label('Main button'),
                        TextInput::make('home_journeys_button_secondary')->label('Second button'),
                    ]),
                Section::make('Bike Rides')
                    ->description('Three bike rides from Trips → Bike Rides (the one marked “Show first” leads), with a link to the Cycling page. Write :price where the add-on price should appear.')
                    ->collapsible()
                    ->collapsed()
                    ->components([
                        TextInput::make('home_cycling_eyebrow')->label('Eyebrow text'),
                        TextInput::make('home_cycling_heading')->label('Heading'),
                        Textarea::make('home_cycling_text')->label('Text')->rows(3),
                        TextInput::make('home_cycling_button')->label('Button'),
                    ]),
                Section::make('Why Book With Us')
                    ->description('The heading and three feature cards.')
                    ->collapsible()
                    ->collapsed()
                    ->columns(2)
                    ->components([
                        TextInput::make('home_why_heading')->label('Heading'),
                        Textarea::make('home_why_text')->label('Text')->rows(2),
                        TextInput::make('home_feature_1_title')->label('Feature 1 title'),
                        Textarea::make('home_feature_1_text')->label('Feature 1 text')->rows(2),
                        TextInput::make('home_feature_2_title')->label('Feature 2 title'),
                        Textarea::make('home_feature_2_text')->label('Feature 2 text')->rows(2),
                        TextInput::make('home_feature_3_title')->label('Feature 3 title'),
                        Textarea::make('home_feature_3_text')->label('Feature 3 text')->rows(2),
                    ]),
                Section::make('Mid-Page Call To Action')
                    ->collapsible()
                    ->collapsed()
                    ->components([
                        TextInput::make('home_midcta_title')->label('Title'),
                        Textarea::make('home_midcta_text')->label('Body text')->rows(2),
                    ]),
                Section::make('Great Migration Calendar')
                    ->description('The seasonal migration map and calendar.')
                    ->collapsible()
                    ->collapsed()
                    ->columns(2)
                    ->components([
                        MediaField::make('home_migration_map', 'Migration Map Image'),
                        TextInput::make('home_migration_eyebrow')->label('Eyebrow text'),
                        TextInput::make('home_migration_heading')->label('Heading'),
                        TextInput::make('home_migration_subheading')->label('Sub-heading'),
                        Textarea::make('home_migration_text')->label('Text')->rows(3),
                        TextInput::make('home_migration_1_period')->label('Season 1 months'),
                        TextInput::make('home_migration_1_text')->label('Season 1 text'),
                        TextInput::make('home_migration_2_period')->label('Season 2 months'),
                        TextInput::make('home_migration_2_text')->label('Season 2 text'),
                        TextInput::make('home_migration_3_period')->label('Season 3 months'),
                        TextInput::make('home_migration_3_text')->label('Season 3 text'),
                        TextInput::make('home_migration_4_period')->label('Season 4 months'),
                        TextInput::make('home_migration_4_text')->label('Season 4 text'),
                        TextInput::make('home_migration_button')->label('Button'),
                    ]),
                Section::make('How It Works')
                    ->description('The three steps and the "Let’s Plan Your Safari" card.')
                    ->collapsible()
                    ->collapsed()
                    ->columns(2)
                    ->components([
                        TextInput::make('home_steps_heading')->label('Heading')->columnSpanFull(),
                        TextInput::make('home_step_1_title')->label('Step 1 title'),
                        Textarea::make('home_step_1_text')->label('Step 1 text')->rows(2),
                        TextInput::make('home_step_2_title')->label('Step 2 title'),
                        Textarea::make('home_step_2_text')->label('Step 2 text')->rows(2),
                        TextInput::make('home_step_3_title')->label('Step 3 title'),
                        Textarea::make('home_step_3_text')->label('Step 3 text')->rows(2),
                        MediaField::make('home_expert_photo', 'Safari Expert Photo'),
                        TextInput::make('home_expert_heading')->label('Card heading'),
                        Textarea::make('home_expert_text')->label('Card text')->rows(2),
                        TextInput::make('home_expert_button')->label('Card button'),
                    ]),
                Section::make('Team')
                    ->description('The team carousel (team members are managed under Team Members).')
                    ->collapsible()
                    ->collapsed()
                    ->components([
                        TextInput::make('home_team_eyebrow')->label('Eyebrow text'),
                        TextInput::make('home_team_heading')->label('Heading'),
                        Textarea::make('home_team_text')->label('Text')->rows(2),
                        TextInput::make('home_team_button')->label('Button'),
                    ]),
                Section::make('Impact Spotlight')
                    ->description('The dark community-impact banner (shown while the "charity" page is published).')
                    ->collapsible()
                    ->collapsed()
                    ->components([
                        TextInput::make('home_impact_eyebrow')->label('Eyebrow text'),
                        TextInput::make('home_impact_title')->label('Title'),
                        Textarea::make('home_impact_text')->label('Body text')->rows(3),
                        TextInput::make('home_impact_button')->label('Button'),
                        MediaField::make('home_impact', 'Banner Photo'),
                    ]),
                Section::make('Safari in Motion')
                    ->description('A row of short videos from the media library, shown above the blog stories.')
                    ->collapsible()
                    ->collapsed()
                    ->components([
                        TextInput::make('home_videos_eyebrow')->label('Eyebrow text'),
                        TextInput::make('home_videos_heading')->label('Heading'),
                        Textarea::make('home_videos_text')->label('Text')->rows(2),
                        MediaField::make('home_videos', 'Videos', multiple: true, heading: 'Videos — shown in this order', accept: 'video'),
                    ]),
                Section::make('Blog Stories')
                    ->description('The latest stories carousel.')
                    ->collapsible()
                    ->collapsed()
                    ->components([
                        TextInput::make('home_blog_eyebrow')->label('Eyebrow text'),
                        TextInput::make('home_blog_heading')->label('Heading'),
                        Textarea::make('home_blog_text')->label('Text')->rows(2),
                        TextInput::make('home_blog_button')->label('Button'),
                    ]),
                Section::make('SEO')
                    ->description('The homepage title, description and keywords. The focus keyphrase, share image and full analysis are under SEO → Main Pages SEO.')
                    ->collapsible()
                    ->collapsed()
                    ->components([
                        TextInput::make('home_seo_title')->label('Meta title')->maxLength(70),
                        Textarea::make('home_seo_description')->label('Meta description')->rows(2)->maxLength(320),
                        Textarea::make('home_seo_keywords')->label('Meta keywords')->rows(2)
                            ->helperText('Comma-separated. Modern search engines mostly ignore this tag, but it is still read by some directories and travel search tools.'),
                    ]),
            ])
            ->statePath('data');
    }

    /**
     * @return array<string, bool>
     */
    protected function sharedSettingValues(): array
    {
        return collect(static::SECTIONS)->mapWithKeys(fn (string $label, string $key) => [$key => static::showsSection($key)])->all();
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $this->saveLocalizedSettings($state);

        foreach (array_keys(static::SECTIONS) as $key) {
            Setting::set($key, ! empty($state[$key]) ? '1' : '0');
        }

        $this->form->saveRelationships();

        Notification::make()
            ->title('Homepage content saved ('.$this->getLocales()[$this->activeLocale].')')
            ->success()
            ->send();
    }
}
