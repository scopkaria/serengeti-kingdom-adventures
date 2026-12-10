<?php

namespace App\Filament\Resources\AddOns\Pages;

use App\Filament\Concerns\AttachesPendingMedia;
use App\Filament\Resources\AddOns\AddOnResource;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateAddOn extends CreateRecord
{
    use AttachesPendingMedia;
    use Translatable;

    protected static string $resource = AddOnResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
        ];
    }
}
