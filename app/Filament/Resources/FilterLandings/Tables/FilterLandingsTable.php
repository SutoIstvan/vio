<?php

namespace App\Filament\Resources\FilterLandings\Tables;

use App\Enums\Locale;
use App\Models\FilterLanding;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FilterLandingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['urls', 'category.parent', 'attributeValue.productAttribute']))
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('h1')
                    ->label('Заголовок')
                    ->searchable()
                    ->description(fn (FilterLanding $record): string => '/'.$record->urlPathFor(Locale::Uk)),
                TextColumn::make('category.name')
                    ->label('Категорія'),
                TextColumn::make('attributeValue.value')
                    ->label('Фільтр')
                    ->description(fn (FilterLanding $record): ?string => $record->attributeValue->productAttribute?->translation('name', Locale::Uk)),
                IconColumn::make('has_russian_version')
                    ->label('RU-версія')
                    ->state(fn (FilterLanding $record): bool => $record->hasVersionIn(Locale::Ru))
                    ->boolean(),
                ToggleColumn::make('is_active')
                    ->label('Активна'),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('На сайті')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (FilterLanding $record): ?string => $record->urlFor(Locale::Uk), shouldOpenInNewTab: true)
                    ->visible(fn (FilterLanding $record): bool => $record->isPublishedIn(Locale::Uk)),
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
