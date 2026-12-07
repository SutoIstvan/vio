<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    /**
     * Categories, characteristics and SKUs are saved after the product
     * itself, so the search text is rebuilt once they are in place.
     */
    protected function afterCreate(): void
    {
        /** @var Product $product */
        $product = $this->getRecord();

        $product->refreshSearchText();
    }
}
