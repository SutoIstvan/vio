<?php

namespace App\Filament\Resources\Products\Tables;

use App\Enums\Locale;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Product;
use App\Support\Money;
use App\Support\Search\ProductSearch;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['urls', 'variants', 'primaryCategory']))
            ->defaultSort('position')
            ->reorderable('position')
            ->columns([
                SpatieMediaLibraryImageColumn::make('images')
                    ->label('')
                    ->collection('images')
                    ->conversion('w400-webp')
                    ->limit(1)
                    ->square()
                    ->imageSize(40),
                TextColumn::make('name')
                    ->label('Назва')
                    // Same search as the storefront: both languages, SKUs, layout typos.
                    ->searchable(query: fn (Builder $query, string $search): Builder => app(ProductSearch::class)->apply($query, $search))
                    ->description(fn (Product $record): string => '/'.$record->translation('slug', Locale::Uk)),
                TextColumn::make('type')
                    ->label('Тип')
                    ->badge()
                    ->toggleable(),
                TextColumn::make('primaryCategory.name')
                    ->label('Категорія')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('price')
                    ->label('Ціна')
                    ->state(fn (Product $record): ?int => $record->variants->where('is_active', true)->min('price'))
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '—' : Money::format($state))
                    ->description(fn (Product $record): string => $record->variants->pluck('sku')->implode(', ')),
                IconColumn::make('has_russian_version')
                    ->label('RU-версія')
                    ->state(fn (Product $record): bool => $record->hasVersionIn(Locale::Ru))
                    ->boolean()
                    ->toggleable(),
                ToggleColumn::make('is_featured')
                    ->label('Хіт'),
                ToggleColumn::make('is_active')
                    ->label('Активний'),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Тип')
                    ->options(ProductType::class),
                SelectFilter::make('categories')
                    ->label('Категорія')
                    ->relationship('categories', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Category $record): string => (string) $record->translation('name', Locale::Uk))
                    ->preload(),
                TernaryFilter::make('is_active')
                    ->label('Активний'),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('На сайті')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Product $record): ?string => $record->urlFor(Locale::Uk), shouldOpenInNewTab: true)
                    ->visible(fn (Product $record): bool => $record->isPublishedIn(Locale::Uk)),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
