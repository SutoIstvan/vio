<?php

namespace App\Filament\Resources\ProductAttributes\Pages;

use App\Filament\Resources\ProductAttributes\ProductAttributeResource;
use App\Models\ProductAttribute;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProductAttribute extends EditRecord
{
    protected static string $resource = ProductAttributeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // The storefront relies on these codes (product facts, flavour notes).
            DeleteAction::make()
                ->hidden(fn (ProductAttribute $record): bool => in_array($record->code, ProductAttribute::SYSTEM_CODES, true)),
        ];
    }
}
