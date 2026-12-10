<?php

namespace App\Filament\Resources\Destinations\Pages;

use App\Filament\Concerns\AttachesPendingMedia;
use App\Filament\Resources\Destinations\DestinationResource;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateDestination extends CreateRecord
{
    use AttachesPendingMedia;
    use Translatable;

    protected static string $resource = DestinationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
        ];
    }
}
