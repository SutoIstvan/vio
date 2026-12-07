<?php

namespace App\Filament\Resources\FilterLandings\Pages;

use App\Filament\Resources\FilterLandings\FilterLandingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFilterLandings extends ListRecords
{
    protected static string $resource = FilterLandingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
