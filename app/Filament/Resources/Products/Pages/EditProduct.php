<?php

namespace App\Filament\Resources\Products\Pages;

use App\Enums\Locale;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')
                ->label('Переглянути на сайті')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (Product $record): ?string => $record->urlFor(Locale::Uk), shouldOpenInNewTab: true)
                ->visible(fn (Product $record): bool => $record->isPublishedIn(Locale::Uk)),
            DeleteAction::make(),
        ];
    }

    /**
     * Categories, characteristics and SKUs are saved after the product
     * itself, so the search text is rebuilt once they are in place.
     */
    protected function afterSave(): void
    {
        /** @var Product $product */
        $product = $this->getRecord();

        $product->refreshSearchText();
    }
}
