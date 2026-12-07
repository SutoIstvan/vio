<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Support\Money;
use App\Support\Phone;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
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
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options(OrderStatus::class)
                    ->multiple(),
                SelectFilter::make('payment_status')
                    ->label('Оплата')
                    ->options(PaymentStatus::class),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
