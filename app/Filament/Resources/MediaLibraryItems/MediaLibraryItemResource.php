<?php

namespace App\Filament\Resources\MediaLibraryItems;

use App\Filament\Resources\MediaLibraryItems\Pages\ListMediaLibraryItems;
use App\Filament\Resources\MediaLibraryItems\Tables\MediaLibraryItemsTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaLibraryItemResource extends Resource
{
    protected static ?string $model = Media::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|\UnitEnum|null $navigationGroup = 'Media';

    protected static ?string $navigationLabel = 'Media Library';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'media item';

    protected static ?string $recordTitleAttribute = 'name';

    public static function table(Table $table): Table
    {
        return MediaLibraryItemsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMediaLibraryItems::route('/'),
        ];
    }
}
