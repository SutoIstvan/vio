<?php

namespace App\Filament\Exports;

use App\Enums\Locale;
use App\Models\ProductVariant;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

/**
 * Packs with their product, price and stock: the spreadsheet to edit and
 * feed back to ProductVariantImporter (same column names). The products
 * list builds the query (ListProducts::variantsOf()).
 */
class ProductVariantExporter extends Exporter
{
    protected static ?string $model = ProductVariant::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('sku')
                ->label('Артикул'),
            ExportColumn::make('product_name')
                ->label('Товар')
                ->state(fn (ProductVariant $record): string => (string) $record->product->translation('name', Locale::Uk))
                ->preventFormulaInjection(),
            ExportColumn::make('net_quantity')
                ->label('Фасування')
                ->state(fn (ProductVariant $record): ?string => $record->sizeLabel()),
            ExportColumn::make('price')
                ->label('Ціна')
                ->formatStateUsing(fn (?int $state): ?string => self::hryvnias($state)),
            ExportColumn::make('compare_at_price')
                ->label('Стара ціна')
                ->formatStateUsing(fn (?int $state): ?string => self::hryvnias($state)),
            ExportColumn::make('stock_qty')
                ->label('Залишок'),
            ExportColumn::make('availability')
                ->label('Наявність'),
            ExportColumn::make('is_active')
                ->label('Активний')
                ->formatStateUsing(fn (bool $state): string => $state ? '1' : '0'),
            ExportColumn::make('url')
                ->label('Адреса')
                ->state(fn (ProductVariant $record): ?string => $record->product->urlFor(Locale::Uk))
                ->enabledByDefault(false),
        ];
    }

    public static function getCompletedNotificationTitle(Export $export): string
    {
        return 'Експорт товарів готовий';
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = trans_choice('Вивантажено :count рядок.|Вивантажено :count рядки.|Вивантажено :count рядків.', $export->successful_rows);

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.trans_choice('Не вдалося вивантажити :count рядок.|Не вдалося вивантажити :count рядки.|Не вдалося вивантажити :count рядків.', $failedRowsCount);
        }

        return $body;
    }

    /**
     * 42050 → "420.50", 42000 → "420": the importer reads both back.
     */
    protected static function hryvnias(?int $kopecks): ?string
    {
        if ($kopecks === null) {
            return null;
        }

        return $kopecks % 100 === 0 ? (string) intdiv($kopecks, 100) : number_format($kopecks / 100, 2, '.', '');
    }
}
