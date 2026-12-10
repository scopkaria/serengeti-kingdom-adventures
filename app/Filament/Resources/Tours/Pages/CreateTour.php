<?php

namespace App\Filament\Resources\Tours\Pages;

use App\Filament\Concerns\AttachesPendingMedia;
use App\Filament\Resources\Tours\TourResource;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

class CreateTour extends CreateRecord
{
    use AttachesPendingMedia;
    use Translatable;

    protected static string $resource = TourResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
        ];
    }
}
