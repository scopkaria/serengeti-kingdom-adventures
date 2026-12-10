<?php

namespace App\Filament\Resources\Destinations\Schemas;

use App\Filament\Support\FormTabs;
use App\Filament\Support\MediaField;
use App\Filament\Support\SeoSchema;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DestinationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components(FormTabs::make([
                Section::make()
                    ->columns(2)
                    ->components([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->columnSpan(1),
                        TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->columnSpan(1),
                        TextInput::make('country')
                            ->maxLength(255),
                        TextInput::make('best_time_to_visit')
                            ->maxLength(255),
                        TextInput::make('latitude')
                            ->numeric()
                            ->minValue(-90)
                            ->maxValue(90)
                            ->helperText('For the map, e.g. -3.1750 (south of the equator is negative). Right-click a place in Google Maps to copy its coordinates.'),
                        TextInput::make('longitude')
                            ->numeric()
                            ->minValue(-180)
                            ->maxValue(180)
                            ->helperText('For the map, e.g. 35.5875.'),
                        TextInput::make('tagline')
                            ->helperText('One line shown under the name in the page banner.')
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Toggle::make('is_featured'),
                        Toggle::make('is_published')
                            ->default(true),
                    ]),
                RichEditor::make('description')
                    ->columnSpanFull(),
                RichEditor::make('highlights')
                    ->label('Highlights')
                    ->helperText('Wildlife, landscapes, and experiences unique to this destination.')
                    ->columnSpanFull(),
                Repeater::make('key_facts')
                    ->label('Key facts')
                    ->helperText('Short facts shown in the bar under the banner, e.g. Size, Best time, Getting there.')
                    ->schema([
                        TextInput::make('label')->required(),
                        TextInput::make('value')->required(),
                    ])
                    ->columns(2)
                    ->reorderable()
                    ->columnSpanFull(),
                Repeater::make('faqs')
                    ->label('Frequently asked questions')
                    ->helperText('Shown at the bottom of the page and sent to Google as FAQ structured data.')
                    ->schema([
                        TextInput::make('question')->required()->columnSpanFull(),
                        Textarea::make('answer')->required()->rows(3)->columnSpanFull(),
                    ])
                    ->reorderable()
                    ->collapsible()
                    ->itemLabel(fn (array $state): ?string => $state['question'] ?? null)
                    ->columnSpanFull(),
                MediaField::make('gallery', 'Gallery Image', multiple: true, heading: 'Gallery images'),
                MediaField::make('videos', 'Video', multiple: true, heading: 'Videos — clips from the media library, shown on the destination page in this order', accept: 'video'),
                SeoSchema::section()
                    ->columnSpanFull(),
            ]));
    }
}
