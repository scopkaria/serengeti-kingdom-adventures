<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\EditsLocalizedSettings;
use App\Filament\Support\MediaField;
use App\Models\BikeRide;
use App\Models\Setting;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * The Cycling page (/cycling): its text in every language, its photos and videos, and the
 * price per person of the bike ride add-on. The rides themselves are under Trips → Bike Rides.
 */
class ManageCyclingPage extends Page
{
    use EditsLocalizedSettings;

    protected string $view = 'filament.pages.manage-cycling-page';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSun;

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Cycling Page';

    protected static ?int $navigationSort = 6;

    protected static ?string $title = 'Cycling Page';

    public ?array $data = [];

    public Setting $brandingSetting;

    public function getSubheading(): ?string
    {
        return 'Write ":price" where the add-on price should appear; it is filled in from the price below.';
    }

    /**
     * Cycling page copy in the visitor's language, with ":price" filled in.
     */
    public static function text(string $key): string
    {
        $price = '$'.number_format(BikeRide::addOnPrice());

        return str_replace(':price', $price, (string) Setting::copy($key, static::defaults()[$key] ?? null));
    }

    protected function localizedSettingKeys(): array
    {
        return array_keys(static::defaults());
    }

    /**
     * @return array<string, mixed>
     */
    protected function sharedSettingValues(): array
    {
        return ['bike_addon_price' => BikeRide::addOnPrice()];
    }

    public function mount(): void
    {
        $this->brandingSetting = Setting::branding();
        $this->fillLocalizedSettings();
    }

    public static function defaults(): array
    {
        return [
            'cycling_hero_eyebrow' => 'Guided Bike Rides',
            'cycling_hero_heading' => 'Tanzania by Bike',
            'cycling_hero_text' => 'Swap the safari vehicle for a mountain bike for a morning or a day. Add a guided ride to any safari, Kilimanjaro climb or beach holiday for :price per person.',
            'cycling_intro_heading' => 'Ride Where the Safari Vehicles Can’t',
            'cycling_intro_text' => 'Our bike rides follow quiet lanes, farm tracks and forest trails through places most travellers only drive past: the crater lake of Lake Duluti, the farms and markets of Mto wa Mbu, the Maasai plains of West Kilimanjaro and the Shira Plateau high on Kilimanjaro itself. Every ride is led by our own guide, with mountain bikes and helmets, and our Land Cruiser carries the bikes to the start.',
            'cycling_addon_heading' => 'Add a Ride to Any Package',
            'cycling_addon_text' => 'Bike rides are not tours of their own: they fit into the safari, climb or beach holiday you choose. Tick “Add a guided bike ride” when you request your trip, and the ride is added for each traveller.',
            'cycling_step_1_title' => 'Choose your trip',
            'cycling_step_1_text' => 'Pick any safari, Kilimanjaro climb or Zanzibar holiday, or ask us to design one for you.',
            'cycling_step_2_title' => 'Add a bike ride',
            'cycling_step_2_text' => 'Tick the bike ride add-on and choose a ride if you have one in mind. It is :price per person.',
            'cycling_step_3_title' => 'We fit it in',
            'cycling_step_3_text' => 'We plan the ride into your itinerary on the day and at the place that suits it best.',
            'cycling_routes_heading' => 'Our Bike Rides',
            'cycling_routes_text' => 'From an easy loop around a crater lake to a high-altitude climb onto the Shira Plateau: every ride below is mapped on the ground.',
            'cycling_map_heading' => 'Every Ride on One Map',
            'cycling_map_text' => 'Press a route to see where it goes, then open its page for the stops and the elevation profile.',
            'cycling_videos_heading' => 'Watch the Ride',
            'cycling_videos_text' => 'Our launch ride around Lake Duluti, and a word from one of our guests.',
            'cycling_gallery_heading' => 'On the Ride',
            'cycling_button' => 'Add a Bike Ride to My Trip',
            'cycling_seo_title' => 'Bike Rides in Tanzania | Guided Cycling Add-Ons',
            'cycling_seo_description' => 'Add a guided bike ride to any Tanzania safari or Kilimanjaro climb: Lake Duluti, Arusha, Mto wa Mbu, West Kilimanjaro and the Shira Plateau.',
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->record($this->brandingSetting)
            ->components([
                Section::make('Add-on price')
                    ->description('The price per person of a bike ride added to any package. It is added to the estimate on the trip request form for each traveller.')
                    ->components([
                        TextInput::make('bike_addon_price')
                            ->label('Price per person')
                            ->prefix('$')
                            ->numeric()
                            ->minValue(0)
                            ->required(),
                    ]),
                Section::make('Hero')
                    ->collapsible()
                    ->components([
                        MediaField::make('cycling_hero', 'Hero Photo'),
                        MediaField::make('cycling_hero_video', 'Hero Video', heading: 'Hero Video — optional, a short silent clip that plays behind the heading', accept: 'video'),
                        TextInput::make('cycling_hero_eyebrow')->label('Eyebrow text'),
                        TextInput::make('cycling_hero_heading')->label('Heading (H1)')->required(fn (): bool => $this->activeLocale === 'en'),
                        Textarea::make('cycling_hero_text')->label('Text')->rows(3),
                        TextInput::make('cycling_button')->label('Button'),
                    ]),
                Section::make('Introduction and how the add-on works')
                    ->collapsible()
                    ->collapsed()
                    ->columns(2)
                    ->components([
                        TextInput::make('cycling_intro_heading')->label('Intro heading')->columnSpanFull(),
                        Textarea::make('cycling_intro_text')->label('Intro text')->rows(4)->columnSpanFull(),
                        TextInput::make('cycling_addon_heading')->label('Add-on heading')->columnSpanFull(),
                        Textarea::make('cycling_addon_text')->label('Add-on text')->rows(3)->columnSpanFull(),
                        TextInput::make('cycling_step_1_title')->label('Step 1 title'),
                        TextInput::make('cycling_step_1_text')->label('Step 1 text'),
                        TextInput::make('cycling_step_2_title')->label('Step 2 title'),
                        TextInput::make('cycling_step_2_text')->label('Step 2 text'),
                        TextInput::make('cycling_step_3_title')->label('Step 3 title'),
                        TextInput::make('cycling_step_3_text')->label('Step 3 text'),
                    ]),
                Section::make('Rides and map')
                    ->collapsible()
                    ->collapsed()
                    ->components([
                        TextInput::make('cycling_routes_heading')->label('Rides heading'),
                        Textarea::make('cycling_routes_text')->label('Rides text')->rows(2),
                        TextInput::make('cycling_map_heading')->label('Map heading'),
                        Textarea::make('cycling_map_text')->label('Map text')->rows(2),
                    ]),
                Section::make('Videos and photos')
                    ->collapsible()
                    ->collapsed()
                    ->components([
                        TextInput::make('cycling_videos_heading')->label('Videos heading'),
                        Textarea::make('cycling_videos_text')->label('Videos text')->rows(2),
                        MediaField::make('cycling_videos', 'Videos', multiple: true, heading: 'Videos — shown in this order', accept: 'video'),
                        TextInput::make('cycling_gallery_heading')->label('Gallery heading'),
                        MediaField::make('cycling_gallery', 'Gallery Photo', multiple: true, heading: 'Photo gallery'),
                    ]),
                Section::make('SEO')
                    ->description('The page title and description. The focus keyphrase, share image and full analysis are under SEO → Main Pages SEO.')
                    ->collapsible()
                    ->collapsed()
                    ->components([
                        TextInput::make('cycling_seo_title')->label('Meta title')->maxLength(70),
                        Textarea::make('cycling_seo_description')->label('Meta description')->rows(2)->maxLength(320),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $this->saveLocalizedSettings($state);
        Setting::set('bike_addon_price', (string) max(0, (int) ($state['bike_addon_price'] ?? BikeRide::DEFAULT_PRICE)));

        $this->form->saveRelationships();

        Notification::make()
            ->title('Cycling page saved ('.$this->getLocales()[$this->activeLocale].')')
            ->success()
            ->send();
    }
}
