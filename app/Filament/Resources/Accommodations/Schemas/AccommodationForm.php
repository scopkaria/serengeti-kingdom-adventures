<?php

namespace App\Filament\Resources\Accommodations\Schemas;

use App\Filament\Support\FormTabs;
use App\Filament\Support\MediaField;
use App\Filament\Support\SeoSchema;
use App\Models\Destination;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AccommodationForm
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
                            ->maxLength(255),
                        TextInput::make('slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        Select::make('destination_id')
                            ->label('Destination')
                            ->options(fn () => Destination::query()->get()->pluck('name', 'id'))
                            ->searchable()
                            ->preload(),
                        TextInput::make('star_rating')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(5),
                        Toggle::make('is_published')
                            ->default(true),
                    ]),
                RichEditor::make('description')
                    ->columnSpanFull(),
                TagsInput::make('amenities')
                    ->columnSpanFull(),
                MediaField::make('gallery', 'Gallery Image', multiple: true, heading: 'Gallery'),
                SeoSchema::section()
                    ->columnSpanFull(),
            ]));
    }
}
