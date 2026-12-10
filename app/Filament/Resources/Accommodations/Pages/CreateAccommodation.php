<?php

namespace App\Filament\Resources\Accommodations\Pages;

use App\Filament\Concerns\AttachesPendingMedia;
use App\Filament\Resources\Accommodations\AccommodationResource;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateAccommodation extends CreateRecord
{
    use AttachesPendingMedia;
    use Translatable;

    protected static string $resource = AccommodationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
        ];
    }
}
