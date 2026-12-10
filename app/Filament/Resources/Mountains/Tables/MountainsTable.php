<?php

namespace App\Filament\Resources\Mountains\Tables;

use App\Filament\Support\SeoColumns;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MountainsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => SeoColumns::eagerLoad($query))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                SpatieMediaLibraryImageColumn::make('hero')->collection('hero')->conversion('thumb')->label('')->circular(),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('elevation_m')->label('Height')->suffix(' m')->numeric()->sortable(),
                TextColumn::make('routes_count')->counts('routes')->label('Routes'),
                ...SeoColumns::make(),
                IconColumn::make('is_published')->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
