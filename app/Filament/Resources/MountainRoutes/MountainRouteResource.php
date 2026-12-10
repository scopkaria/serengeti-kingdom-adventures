<?php

namespace App\Filament\Resources\MountainRoutes;

use App\Filament\Resources\MountainRoutes\Pages\CreateMountainRoute;
use App\Filament\Resources\MountainRoutes\Pages\EditMountainRoute;
use App\Filament\Resources\MountainRoutes\Pages\ListMountainRoutes;
use App\Filament\Resources\MountainRoutes\Schemas\MountainRouteForm;
use App\Filament\Resources\MountainRoutes\Tables\MountainRoutesTable;
use App\Models\MountainRoute;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;

class MountainRouteResource extends Resource
{
    use Translatable;

    protected static ?string $model = MountainRoute::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|\UnitEnum|null $navigationGroup = 'Mountains';

    protected static ?string $navigationLabel = 'Climbing Routes';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return MountainRouteForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MountainRoutesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMountainRoutes::route('/'),
            'create' => CreateMountainRoute::route('/create'),
            'edit' => EditMountainRoute::route('/{record}/edit'),
        ];
    }
}
