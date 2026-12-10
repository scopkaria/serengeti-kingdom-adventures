<?php

namespace App\Filament\Resources\AddOns\Schemas;

use App\Filament\Support\FormTabs;
use App\Filament\Support\MediaField;
use App\Filament\Support\SeoSchema;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AddOnForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components(FormTabs::make([
                Section::make()
                    ->key('add-on-details')
                    ->columns(3)
                    ->components([
                        TextInput::make('name')->required()->maxLength(255)->columnSpan(2),
                        TextInput::make('slug')->required()->maxLength(255)->unique(ignoreRecord: true)
                            ->helperText('The web address: /add-ons/{slug}.'),
                        TextInput::make('price_from')
                            ->label('Price per person from')
                            ->prefix('$')
                            ->numeric()
                            ->minValue(0)
                            ->helperText('Leave empty for “price on request”. Added to the trip estimate for each traveller.'),
                        TextInput::make('price_to')
                            ->label('Price up to (optional)')
                            ->prefix('$')
                            ->numeric()
                            ->minValue(0)
                            ->helperText('Set when the price is a range.'),
                        TextInput::make('sort_order')->numeric()->default(0)->helperText('Lower numbers appear first.'),
                        TextInput::make('tagline')->maxLength(255)->columnSpanFull()->helperText('One line under the name in the page banner and on the card.'),
                        Textarea::make('summary')->rows(3)->columnSpanFull()->helperText('Two sentences for search engines and social sharing.'),
                        Toggle::make('is_new')->label('Show a “New” badge'),
                        Toggle::make('is_published')->default(true),
                    ]),
                RichEditor::make('description')->label('About this add-on')->columnSpanFull(),
                TagsInput::make('inclusions')
                    ->label('What’s included')
                    ->helperText('Written in the language you are editing. Press Enter after each item.')
                    ->columnSpanFull(),
                Repeater::make('key_facts')
                    ->label('Key facts')
                    ->helperText('Shown beside the price under the banner, e.g. Duration, Where, Best time.')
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
