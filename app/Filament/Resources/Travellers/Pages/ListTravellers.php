<?php

namespace App\Filament\Resources\Travellers\Pages;

use App\Filament\Resources\Travellers\TravellerResource;
use Filament\Resources\Pages\ListRecords;

class ListTravellers extends ListRecords
{
    protected static string $resource = TravellerResource::class;
}
