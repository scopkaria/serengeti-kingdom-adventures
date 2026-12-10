<?php

namespace App\Filament\Resources\MountainRoutes\Pages;

use App\Filament\Concerns\AttachesPendingMedia;
use App\Filament\Resources\MountainRoutes\MountainRouteResource;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateMountainRoute extends CreateRecord
{
    use AttachesPendingMedia;
    use Translatable;

    protected static string $resource = MountainRouteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
        ];
    }
}
