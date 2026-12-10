<?php

namespace App\Filament\Resources\Travellers;

use App\Filament\Resources\Travellers\Pages\ListTravellers;
use App\Filament\Resources\Travellers\Tables\TravellersTable;
use App\Models\Traveller;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Website visitors with a wishlist: who they are, which trips they saved and whether
 * they asked for updates. Read-only (travellers manage their own details on the site);
 * staff can only delete a traveller, for privacy requests.
 */
class TravellerResource extends Resource
{
    protected static ?string $model = Traveller::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|\UnitEnum|null $navigationGroup = 'Bookings';

    protected static ?string $navigationLabel = 'Wishlists';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'traveller';

    public static function table(Table $table): Table
    {
        return TravellersTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTravellers::route('/'),
        ];
    }
}
