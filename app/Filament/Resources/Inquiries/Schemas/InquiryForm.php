<?php

namespace App\Filament\Resources\Inquiries\Schemas;

use App\Models\BikeRide;
use App\Models\Tour;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class InquiryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('full_name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->email()
                    ->required()
                    ->maxLength(255),
                TextInput::make('phone')
                    ->tel(),
                TextInput::make('preferred_travel_dates'),
                TextInput::make('traveler_count')
                    ->numeric(),
                TextInput::make('countries_of_interest'),
                TextInput::make('safari_type'),
                Select::make('tour_id')
                    ->label('Related tour')
                    ->options(fn () => Tour::query()->get()->pluck('name', 'id'))
                    ->searchable(),
                Toggle::make('wants_bike_ride')
                    ->label('Bike ride add-on'),
                Select::make('bike_ride_id')
                    ->label('Bike ride')
                    ->options(fn () => BikeRide::query()->get()->pluck('name', 'id'))
                    ->placeholder('Help them choose'),
                TextEntry::make('add_ons')
                    ->label('Other add-ons')
                    ->state(fn ($record): string => collect($record?->add_ons ?? [])->map(fn (array $addOn) => $addOn['name'].($addOn['price_from'] ? ' (from $'.number_format($addOn['price_from']).' per person)' : ' (price on request)'))->implode(', ') ?: 'None'),
                TextInput::make('estimated_total')
                    ->label('Estimate shown to the visitor')
                    ->prefix('$')
                    ->numeric()
                    ->helperText('Package price from, plus the bike ride add-on, for each traveller.'),
                Select::make('status')
                    ->options([
                        'new' => 'New',
                        'contacted' => 'Contacted',
                        'closed' => 'Closed',
                    ])
                    ->required()
                    ->default('new'),
                Textarea::make('message')
                    ->rows(4)
                    ->columnSpanFull(),
            ]);
    }
}
