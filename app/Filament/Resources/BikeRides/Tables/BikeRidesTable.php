<?php

namespace App\Filament\Resources\BikeRides\Tables;

use App\Filament\Support\SeoColumns;
use App\Models\BikeRide;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BikeRidesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => SeoColumns::eagerLoad($query))
            ->columns([
                SpatieMediaLibraryImageColumn::make('featured_image')
                    ->collection('featured_image')
                    ->label('')
                    ->conversion('thumb'),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->limit(50),
                TextColumn::make('distance')
                    ->state(fn (BikeRide $record): ?string => $record->rideDistanceLabel()),
                TextColumn::make('difficulty')
                    ->state(fn (BikeRide $record): ?string => $record->rideDifficultyLabel())
                    ->badge(),
                IconColumn::make('is_new')->label('New')->boolean(),
                ...SeoColumns::make(),
                IconColumn::make('is_published')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
