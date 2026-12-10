<?php

namespace App\Filament\Resources\Downloads\Tables;

use App\Models\Download;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DownloadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('media'))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('preview')->label('')->state(fn (Download $record): ?string => $record->previewUrl()),
                TextColumn::make('title')->searchable()->sortable(),
                TextColumn::make('category')->badge()->formatStateUsing(fn (string $state): string => Download::CATEGORIES[$state] ?? $state),
                TextColumn::make('file')->label('File')->state(fn (Download $record): string => $record->fileLabel() ?? 'Missing: not shown'),
                TextColumn::make('download_count')->label('Downloads')->numeric()->sortable(),
                IconColumn::make('is_published')->label('Published')->boolean(),
            ])
            ->filters([
                SelectFilter::make('category')->options(Download::CATEGORIES),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
