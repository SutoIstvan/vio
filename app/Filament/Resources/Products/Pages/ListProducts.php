<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Exports\ProductVariantExporter;
use App\Filament\Imports\ProductVariantImporter;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Models\ProductVariant;
use Filament\Actions\CreateAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()
                ->exporter(ProductVariantExporter::class)
                ->label('Експорт цін і залишків')
                ->modifyQueryUsing(self::variantsOf(...)),
            ImportAction::make()
                ->importer(ProductVariantImporter::class)
                ->label('Імпорт цін і залишків'),
            CreateAction::make(),
        ];
    }

    /**
     * The export lists packs, not products: those of the products the table
     * currently shows (filters and search applied).
     *
     * @param  Builder<Product>  $query
     * @return Builder<ProductVariant>
     */
    protected static function variantsOf(Builder $query): Builder
    {
        return ProductVariant::query()
            ->whereIn('product_id', $query->reorder()->select('products.id'))
            ->with('product.urls');
    }
}
