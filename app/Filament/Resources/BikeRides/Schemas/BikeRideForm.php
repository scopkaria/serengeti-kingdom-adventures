<?php

namespace App\Filament\Resources\BikeRides\Schemas;

use App\Filament\Support\FormTabs;
use App\Filament\Support\MediaField;
use App\Filament\Support\SeoSchema;
use App\Models\BikeRide;
use App\Models\Destination;
use App\Models\Tour;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BikeRideForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components(FormTabs::make([
                Section::make()
                    ->key('ride-details')
                    ->columns(3)
                    ->components([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->columnSpan(2),
                        TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(table: 'tours', ignoreRecord: true),
                        Toggle::make('is_published')->default(true),
                        Toggle::make('is_featured')
                            ->label('Show first')
                            ->helperText('Listed first on the Cycling page and in the menu'),
                        Toggle::make('is_new')
                            ->label('Show a “New” badge'),
                    ]),
                Section::make('The ride')
                    ->key('ride')
                    ->description('Shown as facts above the text. The price is the same for every ride: see Website → Cycling Page.')
                    ->columns(5)
                    ->columnSpanFull()
                    ->components([
                        TextInput::make('ride.distance_km')->label('Distance (km)')->numeric()->minValue(0),
                        TextInput::make('ride.hours_min')->label('Riding time from (hours)')->numeric()->minValue(0),
                        TextInput::make('ride.hours_max')->label('Riding time up to (hours)')->numeric()->minValue(0),
                        Select::make('ride.difficulty')->label('Difficulty')->options(Tour::RIDE_DIFFICULTIES),
                        TextInput::make('ride.ascent_m')->label('Climbing (m)')->numeric()->minValue(0),
                        TextInput::make('max_altitude')->label('Highest point (m)')->numeric()->minValue(0),
                        // The mapped route (its line and numbered stops), kept as it is when the form is saved.
                        Hidden::make('ride.waypoints'),
                        Hidden::make('ride.track'),
                    ]),
                Section::make('What’s included')
                    ->key('included')
                    ->description('Tick everything the ride includes; it is shown on the ride page in every language. Add anything else below.')
                    ->columnSpanFull()
                    ->components([
                        CheckboxList::make('ride.included')
                            ->label('Included')
                            ->options(BikeRide::INCLUDED_OPTIONS)
                            ->default(BikeRide::DEFAULT_INCLUDED)
                            ->columns(3)
                            ->bulkToggleable(),
                        TagsInput::make('inclusions')
                            ->label('Other things included')
                            ->placeholder('e.g. Visit to a coffee farm')
                            ->helperText('Written in the language you are editing. Press Enter after each item.'),
                        TagsInput::make('exclusions')
                            ->label('Not included')
                            ->placeholder('e.g. Tips for your guide')
                            ->helperText('Written in the language you are editing. Press Enter after each item.'),
                    ]),
                Select::make('destinations')
                    ->relationship('destinations', 'name')
                    ->options(fn () => Destination::query()->get()->pluck('name', 'id'))
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->label('Destinations it rides through')
                    ->columnSpanFull(),
                RichEditor::make('overview')
                    ->label('About the ride')
                    ->columnSpanFull(),
                MediaField::make('featured_image', 'Featured Image'),
                MediaField::make('gallery', 'Gallery Image', multiple: true, heading: 'Gallery'),
                MediaField::make('route_map', 'Printed route map', heading: 'Printed route map — an image of the route, shown under the map'),
                MediaField::make('video', 'Video', heading: 'Video — a clip from the media library, shown on the ride page', accept: 'video'),
                TextInput::make('video_url')
                    ->label('Or a video link')
                    ->helperText('An Instagram reel or YouTube link, used when no video file is chosen above.')
                    ->url()
                    ->maxLength(255)
                    ->columnSpanFull(),
                SeoSchema::section()->columnSpanFull(),
            ]));
    }
}
