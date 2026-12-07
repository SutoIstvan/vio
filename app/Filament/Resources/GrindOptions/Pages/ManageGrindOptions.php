<?php

namespace App\Filament\Resources\GrindOptions\Pages;

use App\Filament\Resources\GrindOptions\GrindOptionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageGrindOptions extends ManageRecords
{
    protected static string $resource = GrindOptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
