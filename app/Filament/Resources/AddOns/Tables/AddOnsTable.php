<?php

namespace App\Filament\Resources\AddOns\Tables;

use App\Filament\Support\SeoColumns;
use App\Models\AddOn;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AddOnsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => SeoColumns::eagerLoad($query))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                SpatieMediaLibraryImageColumn::make('featured_image')->collection('featured_image')->conversion('thumb')->label('')->circular(),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('price')->label('Price per person')->state(fn (AddOn $record): string => $record->priceLabel() ?? 'On request'),
                IconColumn::make('is_new')->label('New')->boolean(),
                ...SeoColumns::make(),
                IconColumn::make('is_published')->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
