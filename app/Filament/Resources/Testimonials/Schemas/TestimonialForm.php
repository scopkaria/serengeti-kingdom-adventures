<?php

namespace App\Filament\Resources\Testimonials\Schemas;

use App\Models\Tour;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TestimonialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('author_name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('author_country')
                    ->maxLength(255),
                Select::make('rating')
                    ->options(array_combine(range(1, 5), range(1, 5)))
                    ->required()
                    ->default(5),
                Select::make('tour_id')
                    ->label('Related tour')
                    ->options(fn () => Tour::query()->get()->pluck('name', 'id'))
                    ->searchable(),
                Textarea::make('quote')
                    ->required()
                    ->rows(4)
                    ->columnSpanFull(),
                Toggle::make('is_published')
                    ->default(true),
            ]);
    }
}
