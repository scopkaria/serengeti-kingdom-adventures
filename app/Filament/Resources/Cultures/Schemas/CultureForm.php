<?php

namespace App\Filament\Resources\Cultures\Schemas;

use App\Filament\Support\FormTabs;
use App\Filament\Support\MediaField;
use App\Filament\Support\SeoSchema;
use App\Models\Destination;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CultureForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components(FormTabs::make([
                Section::make()
                    ->key('culture-details')
                    ->columns(2)
                    ->components([
                        TextInput::make('name')->required()->maxLength(255),
                        TextInput::make('slug')->required()->maxLength(255)->unique(ignoreRecord: true)
                            ->helperText('The web address: /culture/{slug}.'),
                        TextInput::make('tagline')->maxLength(255)->columnSpanFull()->helperText('One line under the name in the page banner and on the card.'),
                        Textarea::make('summary')->rows(3)->columnSpanFull()->helperText('Two sentences for search engines and social sharing.'),
                        Select::make('destinations')
                            ->label('Where to meet them')
                            ->relationship('destinations', 'name')
                            ->options(fn () => Destination::query()->get()->pluck('name', 'id'))
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->columnSpanFull(),
                        TextInput::make('sort_order')->numeric()->default(0)->helperText('Lower numbers appear first.'),
                        Toggle::make('is_published')->default(true),
                    ]),
                RichEditor::make('description')->label('About them')->columnSpanFull(),
                Repeater::make('key_facts')
                    ->label('Key facts')
                    ->helperText('Shown in the bar under the banner, e.g. Region, Language, Way of life.')
                    ->schema([
                        TextInput::make('label')->required(),
                        TextInput::make('value')->required(),
                    ])
                    ->columns(2)
                    ->reorderable()
                    ->defaultItems(0)
                    ->columnSpanFull(),
                Repeater::make('faqs')
                    ->label('Frequently asked questions')
                    ->schema([
                        TextInput::make('question')->required()->columnSpanFull(),
                        Textarea::make('answer')->required()->rows(3)->columnSpanFull(),
                    ])
                    ->reorderable()
                    ->collapsible()
                    ->defaultItems(0)
                    ->columnSpanFull(),
                MediaField::make('featured_image', 'Main Photo'),
                MediaField::make('gallery', 'Gallery Image', multiple: true, heading: 'Gallery'),
                SeoSchema::section()->columnSpanFull(),
            ]));
    }
}
