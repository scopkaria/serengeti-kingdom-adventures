<?php

namespace App\Filament\Resources\AddOns\Pages;

use App\Filament\Resources\AddOns\AddOnResource;
use App\Filament\Support\TranslateAction;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\EditRecord\Concerns\Translatable;

class EditAddOn extends EditRecord
{
    use Translatable;

    protected static string $resource = AddOnResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            TranslateAction::make(),
            DeleteAction::make(),
        ];
    }
}
