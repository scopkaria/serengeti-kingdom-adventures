<?php

namespace App\Filament\Resources\Cultures\Pages;

use App\Filament\Resources\Cultures\CultureResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

class ListCultures extends ListRecords
{
    use Translatable;

    protected static string $resource = CultureResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            CreateAction::make(),
        ];
    }
}
