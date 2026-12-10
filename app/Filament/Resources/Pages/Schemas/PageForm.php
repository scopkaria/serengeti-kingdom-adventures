<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Filament\Support\FormTabs;
use App\Filament\Support\MediaField;
use App\Filament\Support\SeoSchema;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components(FormTabs::make([
                TextInput::make('title')
                    ->required()
                    ->live(onBlur: true)
                    ->maxLength(255),
                TextInput::make('slug')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                MediaField::make('featured_image', 'Featured Image'),
                RichEditor::make('body')
                    ->columnSpanFull(),
                Toggle::make('is_published')
                    ->default(true),
                SeoSchema::section()
                    ->columnSpanFull(),
            ]));
    }
}
