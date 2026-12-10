<?php

namespace App\Filament\Resources\Cultures\Pages;

use App\Filament\Resources\Cultures\CultureResource;
use App\Filament\Support\TranslateAction;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;

class EditCulture extends EditRecord
{
    use Translatable;

    protected static string $resource = CultureResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            TranslateAction::make(),
            DeleteAction::make(),
        ];
    }
}
