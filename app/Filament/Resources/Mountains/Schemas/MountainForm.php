<?php

namespace App\Filament\Resources\Mountains\Schemas;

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

class MountainForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components(FormTabs::make([
                Section::make()
                    ->columns(2)
                    ->components([
                        TextInput::make('name')->required()->maxLength(255),
                        TextInput::make('slug')->required()->maxLength(255)->unique(ignoreRecord: true)
                            ->helperText('The web address: /mountains/{slug}.'),
                        TextInput::make('elevation_m')->label('Height (metres)')->numeric()->minValue(0)->maxValue(9000),
                        TextInput::make('location')->maxLength(255)->helperText('e.g. Kilimanjaro Region, northern Tanzania'),
                        TextInput::make('best_time')->label('Best time to climb')->maxLength(255),
                        TextInput::make('sort_order')->numeric()->default(0)->helperText('Lower numbers appear first.'),
                        TextInput::make('latitude')->numeric()->minValue(-90)->maxValue(90)->helperText('Summit position, e.g. -3.0764'),
                        TextInput::make('longitude')->numeric()->minValue(-180)->maxValue(180)->helperText('e.g. 37.3540'),
                        TextInput::make('tagline')->maxLength(255)->columnSpanFull()->helperText('One line under the name in the page banner.'),
                        Textarea::make('summary')->rows(3)->columnSpanFull()->helperText('Two or three sentences for the mountain card on the Mountains page.'),
                        Toggle::make('is_published')->default(true),
                    ]),
                RichEditor::make('description')->columnSpanFull(),
                Repeater::make('key_facts')
                    ->label('Key facts')
                    ->helperText('Shown in the bar under the banner, e.g. Summit, Routes, Best months.')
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
                MediaField::make('hero', 'Banner Image'),
                MediaField::make('gallery', 'Gallery Image', multiple: true, heading: 'Gallery images'),
                SeoSchema::section()->columnSpanFull(),
            ]));
    }
}
