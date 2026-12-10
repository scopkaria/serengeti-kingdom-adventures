<?php

namespace App\Filament\Resources\Tours\Schemas;

use App\Filament\Support\FormTabs;
use App\Filament\Support\MediaField;
use App\Filament\Support\SeoSchema;
use App\Models\Destination;
use App\Models\Tour;
use App\Models\TourCategory;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class TourForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components(FormTabs::make([
                Section::make()
                    ->columns(3)
                    ->components([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->columnSpan(2),
                        Select::make('type')
                            ->options([
                                'safari' => 'Safari',
                                'trekking' => 'Trekking',
                                'zanzibar' => 'Zanzibar',
                                'combo' => 'Combo',
                            ])
                            ->required()
                            ->native(false),
                        TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->columnSpan(2),
                        TextInput::make('duration_days')
                            ->label('Duration (days)')
                            ->numeric(),
                        TextInput::make('max_altitude')
                            ->label('Max altitude (m)')
                            ->helperText('Trekking routes only')
                            ->numeric(),
                        TextInput::make('price_from')
                            ->label('Price from')
                            ->numeric()
                            ->prefix('$'),
                        TextInput::make('price_to')
                            ->label('Price up to (optional)')
                            ->helperText('Set when the tour is priced as a range')
                            ->numeric()
                            ->prefix('$'),
                        TextInput::make('currency')
                            ->default('USD')
                            ->maxLength(3),
                        Toggle::make('is_featured'),
                        Toggle::make('is_new')
                            ->label('Show a “New” badge')
                            ->helperText('On the tour, its card and in the Safaris menu'),
                        Toggle::make('is_published')
                            ->default(true),
                    ]),
                Select::make('categories')
                    ->relationship('categories', 'name')
                    ->options(fn () => TourCategory::query()->get()->pluck('name', 'id'))
                    ->multiple()
                    ->preload()
                    ->searchable(),
                Select::make('destinations')
                    ->relationship('destinations', 'name')
                    ->options(fn () => Destination::query()->get()->pluck('name', 'id'))
                    ->multiple()
                    ->reorderable()
                    ->helperText('Add them in the order the safari visits them (drag to reorder): this is the route drawn on the tour map.')
                    ->saveRelationshipsUsing(fn (Tour $record, ?array $state, Get $get) => $record->destinations()->sync(
                        collect($state ?? [])->values()->mapWithKeys(fn ($id, int $position) => [$id => [
                            'sort_order' => $position,
                            'transport' => in_array($id, $get('flight_destinations') ?? []) ? 'flight' : 'drive',
                        ]])->all(),
                    ))
                    ->preload()
                    ->searchable(),
                Select::make('flight_destinations')
                    ->label('Stops reached by flight')
                    ->options(fn () => Destination::query()->get()->pluck('name', 'id'))
                    ->multiple()
                    ->helperText('Choose the destinations above that guests fly to. The map draws those legs as flights; every other leg is drawn as a drive.')
                    ->afterStateHydrated(fn (Select $component, ?Tour $record) => $component->state(
                        $record?->destinations()->wherePivot('transport', 'flight')->pluck('destinations.id')->all() ?? [],
                    ))
                    ->dehydrated(false)
                    ->preload()
                    ->searchable(),
                RichEditor::make('overview')
                    ->columnSpanFull(),
                Repeater::make('itinerary')
                    ->label('Day-by-day itinerary')
                    ->schema([
                        TextInput::make('day')
                            ->label('Day')
                            ->numeric()
                            ->required(),
                        TextInput::make('title')
                            ->required()
                            ->columnSpan(3),
                        TextInput::make('camp')
                            ->label('Camp / stop (optional)'),
                        TextInput::make('altitude')
                            ->label('Altitude (optional)'),
                        TextInput::make('distance')
                            ->label('Distance (optional)'),
                        TextInput::make('hours')
                            ->label('Hiking hours (optional)'),
                        RichEditor::make('description')
                            ->columnSpanFull(),
                    ])
                    ->columns(4)
                    ->collapsible()
                    ->reorderable()
                    ->columnSpanFull(),
                TagsInput::make('inclusions')
                    ->columnSpanFull(),
                TagsInput::make('exclusions')
                    ->columnSpanFull(),
                TagsInput::make('fitness_requirements')
                    ->label('Fitness requirements')
                    ->helperText('Trekking routes only')
                    ->columnSpanFull(),
                TagsInput::make('what_to_bring')
                    ->label('What to bring')
                    ->helperText('Trekking routes only')
                    ->columnSpanFull(),
                MediaField::make('featured_image', 'Featured Image'),
                MediaField::make('gallery', 'Gallery Image', multiple: true, heading: 'Gallery'),
                MediaField::make('video', 'Video', heading: 'Video — a clip from the media library, shown on the tour page', accept: 'video'),
                TextInput::make('video_url')
                    ->label('Or a video link')
                    ->helperText('An Instagram reel or YouTube link, used when no video file is chosen above. Visitors load it with a click, so Instagram or YouTube set no cookies until then.')
                    ->url()
                    ->maxLength(255)
                    ->columnSpanFull(),
                SeoSchema::section()
                    ->columnSpanFull(),
            ]));
    }
}
