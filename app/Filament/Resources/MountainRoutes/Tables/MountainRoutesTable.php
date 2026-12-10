<?php

namespace App\Filament\Resources\MountainRoutes\Tables;

use App\Filament\Support\SeoColumns;
use App\Models\MountainRoute;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MountainRoutesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => SeoColumns::eagerLoad($query))
            ->defaultSort('sort_order')
            ->columns([
                SpatieMediaLibraryImageColumn::make('hero')->collection('hero')->conversion('thumb')->label('')->circular(),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('mountain.name')->label('Mountain')->sortable(),
                TextColumn::make('min_days')->label('Days')
                    ->formatStateUsing(fn ($state, MountainRoute $record) => $record->max_days && $record->max_days !== $state ? $state.'–'.$record->max_days : $state),
                TextColumn::make('difficulty')->badge(),
                TextColumn::make('tour.name')->label('Package')->placeholder('—')->limit(30),
                ...SeoColumns::make(),
                IconColumn::make('is_published')->boolean(),
            ])
            ->filters([SelectFilter::make('mountain')->relationship('mountain', 'name'), SeoColumns::filter()])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
