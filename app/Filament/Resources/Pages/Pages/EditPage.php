<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Enums\Locale;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')
                ->label('Переглянути на сайті')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (Page $record): ?string => $record->urlFor(Locale::Uk), shouldOpenInNewTab: true)
                ->visible(fn (Page $record): bool => $record->isPublishedIn(Locale::Uk)),
            DeleteAction::make(),
        ];
    }
}
