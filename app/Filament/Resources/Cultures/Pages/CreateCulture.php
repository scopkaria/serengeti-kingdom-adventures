<?php

namespace App\Filament\Resources\Cultures\Pages;

use App\Filament\Concerns\AttachesPendingMedia;
use App\Filament\Resources\Cultures\CultureResource;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateCulture extends CreateRecord
{
    use AttachesPendingMedia;
    use Translatable;

    protected static string $resource = CultureResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
        ];
    }
}
