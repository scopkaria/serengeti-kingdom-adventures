<?php

namespace App\Filament\Resources\BikeRides;

use App\Filament\Resources\BikeRides\Pages\CreateBikeRide;
use App\Filament\Resources\BikeRides\Pages\EditBikeRide;
use App\Filament\Resources\BikeRides\Pages\ListBikeRides;
use App\Filament\Resources\BikeRides\Schemas\BikeRideForm;
use App\Filament\Resources\BikeRides\Tables\BikeRidesTable;
use App\Models\BikeRide;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;

/**
 * Guided bike rides: add-ons to any package, each with its mapped route.
 */
class BikeRideResource extends Resource
{
    use Translatable;

    protected static ?string $model = BikeRide::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSun;

    protected static string|\UnitEnum|null $navigationGroup = 'Trips';

    protected static ?string $navigationLabel = 'Bike Rides';

    protected static ?string $modelLabel = 'bike ride';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return BikeRideForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BikeRidesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBikeRides::route('/'),
            'create' => CreateBikeRide::route('/create'),
            'edit' => EditBikeRide::route('/{record}/edit'),
        ];
    }
}
