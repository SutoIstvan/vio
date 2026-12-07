<?php

namespace App\Filament\Resources\FilterLandings\Pages;

use App\Enums\Locale;
use App\Filament\Resources\FilterLandings\FilterLandingResource;
use App\Models\FilterLanding;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditFilterLanding extends EditRecord
{
    protected static string $resource = FilterLandingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')
                ->label('Переглянути на сайті')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (FilterLanding $record): ?string => $record->urlFor(Locale::Uk), shouldOpenInNewTab: true)
                ->visible(fn (FilterLanding $record): bool => $record->isPublishedIn(Locale::Uk)),
            DeleteAction::make(),
        ];
    }
}
