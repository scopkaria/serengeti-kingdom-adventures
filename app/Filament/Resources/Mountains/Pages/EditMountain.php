<?php

namespace App\Filament\Resources\Mountains\Pages;

use App\Filament\Resources\Mountains\MountainResource;
use App\Filament\Support\TranslateAction;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;

class EditMountain extends EditRecord
{
    use Translatable;

    protected static string $resource = MountainResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            TranslateAction::make(),
            DeleteAction::make(),
        ];
    }
}
