<?php

namespace App\Filament\Resources\BikeRides\Pages;

use App\Filament\Resources\BikeRides\BikeRideResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

class ListBikeRides extends ListRecords
{
    use Translatable;

    protected static string $resource = BikeRideResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            CreateAction::make(),
        ];
    }
}
