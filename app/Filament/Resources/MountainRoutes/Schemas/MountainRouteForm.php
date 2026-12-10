<?php

namespace App\Filament\Resources\MountainRoutes\Schemas;

use App\Filament\Support\FormTabs;
use App\Filament\Support\MediaField;
use App\Filament\Support\SeoSchema;
use App\Models\MountainRoute;
use App\Models\Tour;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class MountainRouteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components(FormTabs::make([
                Section::make()
                    ->columns(3)
                    ->components([
                        Select::make('mountain_id')->relationship('mountain', 'name')->required()->preload()->searchable(),
                        TextInput::make('name')->required()->maxLength(255),
                        TextInput::make('slug')->required()->maxLength(255)
                            ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('mountain_id', $get('mountain_id')))
                            ->helperText('The web address: /mountains/{mountain}/{slug}.'),
                        TextInput::make('nickname')->maxLength(255)->helperText('Optional, e.g. The "Whiskey" Route'),
                        Select::make('tour_id')
                            ->label('Tour package on this route')
                            ->options(fn () => Tour::query()->where('type', 'trekking')->get()->pluck('name', 'id'))
                            ->searchable()
                            ->helperText('The route page links to it, and uses its day-by-day itinerary when the route has none of its own.'),
                        TextInput::make('sort_order')->numeric()->default(0),
                        TextInput::make('tagline')->maxLength(255)->columnSpanFull(),
                        Textarea::make('summary')->rows(3)->columnSpanFull()->helperText('Two or three sentences shown at the top of the route page.'),
                        TextInput::make('min_days')->label('Days (from)')->numeric()->minValue(1),
                        TextInput::make('max_days')->label('Days (to)')->numeric()->minValue(1),
                        TextInput::make('distance_km')->label('Distance (km)')->numeric()->minValue(1),
                        TextInput::make('summit_m')->label('Summit height (m)')->numeric(),
                        Select::make('difficulty')->options(['moderate' => 'Moderate', 'challenging' => 'Challenging', 'demanding' => 'Demanding', 'strenuous' => 'Strenuous']),
                        Select::make('traffic')->label('Crowds')->options(['quiet' => 'Quiet', 'moderate' => 'Moderate traffic', 'busy' => 'Busy']),
                        Select::make('accommodation')->label('Sleeping')->options(['camping' => 'Camping', 'huts' => 'Mountain huts']),
                        TextInput::make('start_point')->label('Starts at')->maxLength(255),
                        TextInput::make('end_point')->label('Finishes at')->maxLength(255),
                        TextInput::make('best_for')->label('Best for')->maxLength(255)->columnSpanFull(),
                        Toggle::make('is_published')->default(true),
                    ]),
                RichEditor::make('description')->columnSpanFull(),
                Repeater::make('highlights')
                    ->label('Why choose this route')
                    ->simple(TextInput::make('item')->required())
                    ->reorderable()
                    ->columnSpanFull(),
                Repeater::make('considerations')
                    ->label('Good to know')
                    ->simple(TextInput::make('item')->required())
                    ->reorderable()
                    ->columnSpanFull(),
                Repeater::make('waypoints')
                    ->label('Gates, camps and high points (in walking order)')
                    ->helperText('Drawn on the route map and the altitude profile. The trail line itself was imported from OpenStreetMap. Coordinates: right-click a place in Google Maps to copy them.')
                    ->schema([
                        TextInput::make('name')->required()->columnSpan(2),
                        TextInput::make('altitude')->label('Altitude (m)')->numeric(),
                        Select::make('kind')->options(array_combine(MountainRoute::WAYPOINT_KINDS, ['Gate', 'Camp', 'Hut', 'Landmark', 'Summit']))->default('camp')->required(),
                        TextInput::make('lat')->label('Latitude')->numeric(),
                        TextInput::make('lng')->label('Longitude')->numeric(),
                    ])
                    ->columns(6)
                    ->reorderable()
                    ->collapsible()
                    ->itemLabel(fn (array $state): ?string => trim(($state['name'] ?? '').(filled($state['altitude'] ?? null) ? ' · '.$state['altitude'].' m' : '')))
                    ->columnSpanFull(),
                Repeater::make('itinerary')
                    ->label('Day-by-day itinerary (leave empty to use the linked tour package\'s)')
                    ->schema([
                        TextInput::make('day')->numeric()->required(),
                        TextInput::make('title')->required()->columnSpan(3),
                        TextInput::make('camp')->label('Overnight (optional)'),
                        TextInput::make('altitude')->label('Altitude (optional)'),
                        TextInput::make('distance')->label('Distance (optional)'),
                        TextInput::make('hours')->label('Hiking hours (optional)'),
                        RichEditor::make('description')->columnSpanFull(),
                    ])
                    ->columns(4)
                    ->collapsible()
                    ->reorderable()
                    ->itemLabel(fn (array $state): ?string => isset($state['day']) ? 'Day '.$state['day'].': '.($state['title'] ?? '') : null)
                    ->columnSpanFull(),
                Repeater::make('faqs')
                    ->label('Frequently asked questions')
                    ->schema([
                        TextInput::make('question')->required()->columnSpanFull(),
                        Textarea::make('answer')->required()->rows(3)->columnSpanFull(),
                    ])
                    ->reorderable()
                    ->collapsible()
                    ->itemLabel(fn (array $state): ?string => $state['question'] ?? null)
                    ->columnSpanFull(),
                MediaField::make('hero', 'Banner Image'),
                SeoSchema::section()->columnSpanFull(),
            ]));
    }
}
