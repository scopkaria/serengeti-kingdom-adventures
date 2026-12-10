<?php

namespace App\Filament\Resources\Travellers\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TravellersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('last_login_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('wishlist'))
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('wishlist.name')
                    ->label('Saved trips')
                    ->badge()
                    ->listWithLineBreaks()
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->placeholder('Nothing saved yet'),
                TextColumn::make('wishlist_count')
                    ->label('Trips')
                    ->counts('wishlist')
                    ->sortable(),
                IconColumn::make('wants_updates')
                    ->label('Wants updates')
                    ->boolean(),
                TextColumn::make('last_login_at')
                    ->label('Last visit')
                    ->since()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Joined')
                    ->date()
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('wants_updates')
                    ->label('Wants updates'),
                Filter::make('has_trips')
                    ->label('Has saved trips')
                    ->query(fn (Builder $query) => $query->has('wishlist')),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->modalDescription('This deletes the traveller, their wishlist and their sign-in history. Use it for privacy requests.'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
