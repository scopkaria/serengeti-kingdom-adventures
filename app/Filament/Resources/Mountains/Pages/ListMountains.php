<?php

namespace App\Filament\Resources\Mountains\Pages;

use App\Filament\Resources\Mountains\MountainResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

class ListMountains extends ListRecords
{
    use Translatable;

    protected static string $resource = MountainResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            CreateAction::make(),
        ];
    }
}
