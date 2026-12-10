<?php

namespace App\Filament\Resources\Mountains\Pages;

use App\Filament\Concerns\AttachesPendingMedia;
use App\Filament\Resources\Mountains\MountainResource;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateMountain extends CreateRecord
{
    use AttachesPendingMedia;
    use Translatable;

    protected static string $resource = MountainResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
        ];
    }
}
