<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Enums\Locale;
use App\Filament\Resources\Categories\CategoryResource;
use App\Models\Category;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')
                ->label('Переглянути на сайті')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (Category $record): ?string => $record->urlFor(Locale::Uk), shouldOpenInNewTab: true)
                ->visible(fn (Category $record): bool => $record->isPublishedIn(Locale::Uk)),
            DeleteAction::make()
                ->hidden(fn (Category $record): bool => $record->children()->exists()),
        ];
    }
}
