<?php

namespace App\Filament\Imports;

use App\Enums\Availability;
use App\Models\ProductVariant;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Validation\Rule;

/**
 * Bulk price and stock updates from a spreadsheet: rows are matched to
 * existing packs by SKU (new products are created in the admin panel).
 * Prices are in hryvnias, as people type them: "420", "420,50", "1 250 ₴".
 * Empty cells leave the current value untouched.
 */
class ProductVariantImporter extends Importer
{
    protected static ?string $model = ProductVariant::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('sku')
                ->label('Артикул')
                ->requiredMapping()
                // Only used to find the pack: a case-insensitive database
                // match must not rewrite "ETH-250" as "eth-250".
                ->fillRecordUsing(fn (): null => null)
                ->example('ETH-250'),
            ImportColumn::make('price')
                ->label('Ціна')
                ->castStateUsing(self::kopecks(...))
                ->rules(['nullable', 'integer', 'min:1'])
                ->ignoreBlankState()
                ->example('420'),
            ImportColumn::make('compare_at_price')
                ->label('Стара ціна')
                ->castStateUsing(self::kopecks(...))
                ->rules(['nullable', 'integer', 'min:1'])
                ->ignoreBlankState()
                ->example('480'),
            ImportColumn::make('stock_qty')
                ->label('Залишок')
                ->integer()
                ->rules(['nullable', 'integer'])
                ->ignoreBlankState()
                ->example('25'),
            ImportColumn::make('availability')
                ->label('Наявність')
                ->rules(['nullable', Rule::enum(Availability::class)])
                ->ignoreBlankState()
                ->example(Availability::InStock->value),
            ImportColumn::make('is_active')
                ->label('Активний')
                ->boolean()
                ->rules(['nullable', 'boolean'])
                ->ignoreBlankState()
                ->example('1'),
        ];
    }

    public function resolveRecord(): ProductVariant
    {
        $sku = (string) ($this->data['sku'] ?? '');

        if ($sku === '') {
            throw new RowImportFailedException('Не вказано артикул.');
        }

        return ProductVariant::query()->where('sku', $sku)->first()
            ?? throw new RowImportFailedException("Артикул «{$sku}» не знайдено.");
    }

    public static function getCompletedNotificationTitle(Import $import): string
    {
        return 'Імпорт цін і залишків завершено';
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = trans_choice('Оновлено :count рядок.|Оновлено :count рядки.|Оновлено :count рядків.', $import->successful_rows);

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' '.trans_choice(':count рядок з помилкою — завантажте їх списком.|:count рядки з помилками — завантажте їх списком.|:count рядків з помилками — завантажте їх списком.', $failedRowsCount);
        }

        return $body;
    }

    /**
     * "1 250,50 ₴" → 125050. Anything else is passed on to fail validation.
     */
    protected static function kopecks(mixed $state): mixed
    {
        if (! is_string($state) && ! is_numeric($state)) {
            return $state;
        }

        $number = str_replace([',', ' ', "\u{00A0}", '₴', 'грн'], ['.', '', '', '', ''], trim((string) $state));

        return is_numeric($number) ? (int) round((float) $number * 100) : $state;
    }
}
