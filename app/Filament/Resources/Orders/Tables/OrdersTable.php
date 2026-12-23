<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\WaybillActions;
use App\Models\Order;
use App\Support\Money;
use App\Support\NovaPoshta\PrintForm;
use App\Support\Phone;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('number')
                    ->label('№')
                    ->searchable()
                    ->weight('medium'),
                TextColumn::make('created_at')
                    ->label('Створено')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                TextColumn::make('last_name')
                    ->label('Покупець')
                    ->state(fn (Order $record): string => $record->customerName())
                    ->searchable(['last_name', 'first_name']),
                TextColumn::make('phone')
                    ->label('Телефон')
                    ->formatStateUsing(fn (string $state): string => Phone::format($state))
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where(
                        'phone',
                        'like',
                        '%'.preg_replace('/\D/', '', $search).'%',
                    )),
                TextColumn::make('total')
                    ->label('Сума')
                    ->formatStateUsing(fn (int $state): string => Money::format($state))
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge(),
                TextColumn::make('payment_status')
                    ->label('Оплата')
                    ->badge(),
                TextColumn::make('np_city_name')
                    ->label('Доставка')
                    ->description(fn (Order $record): string => $record->delivery_method->getLabel())
                    ->toggleable(),
                TextColumn::make('ttn')
                    ->label('ТТН')
                    ->placeholder('—')
                    ->searchable()
                    ->copyable()
                    ->description(fn (Order $record): ?string => $record->np_status_text),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options(OrderStatus::class)
                    ->multiple(),
                SelectFilter::make('payment_status')
                    ->label('Оплата')
                    ->options(PaymentStatus::class),
                TernaryFilter::make('ttn')
                    ->label('ТТН')
                    ->nullable()
                    ->trueLabel('Є ТТН')
                    ->falseLabel('Без ТТН'),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    WaybillActions::createMany(),
                    WaybillActions::printMany(PrintForm::Marking),
                    WaybillActions::printMany(PrintForm::Waybill),
                    WaybillActions::createScanSheet(),
                ])->label('Нова пошта'),
            ]);
    }
}
