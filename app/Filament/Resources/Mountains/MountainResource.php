<?php

namespace App\Filament\Resources\Mountains;

use App\Filament\Resources\Mountains\Pages\CreateMountain;
use App\Filament\Resources\Mountains\Pages\EditMountain;
use App\Filament\Resources\Mountains\Pages\ListMountains;
use App\Filament\Resources\Mountains\Schemas\MountainForm;
use App\Filament\Resources\Mountains\Tables\MountainsTable;
use App\Models\Mountain;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;

class MountainResource extends Resource
{
    use Translatable;

    protected static ?string $model = Mountain::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|\UnitEnum|null $navigationGroup = 'Mountains';

    protected static ?string $navigationLabel = 'Mountains';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return MountainForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MountainsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMountains::route('/'),
            'create' => CreateMountain::route('/create'),
            'edit' => EditMountain::route('/{record}/edit'),
        ];
    }
}
