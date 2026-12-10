<?php

namespace App\Filament\Resources\MountainRoutes\Pages;

use App\Filament\Resources\MountainRoutes\MountainRouteResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

class ListMountainRoutes extends ListRecords
{
    use Translatable;

    protected static string $resource = MountainRouteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            CreateAction::make(),
        ];
    }
}
