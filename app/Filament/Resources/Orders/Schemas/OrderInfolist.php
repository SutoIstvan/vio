<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use App\Models\OrderItem;
use App\Support\Money;
use App\Support\Phone;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $money = fn (?int $state): string => $state === null ? '—' : Money::format($state);

        return $schema
            ->components([
                Section::make('Замовлення')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('status')->label('Статус')->badge(),
                        TextEntry::make('payment_status')->label('Оплата')->badge(),
                        TextEntry::make('payment_method')->label('Спосіб оплати'),
                        TextEntry::make('created_at')->label('Створено')->dateTime('d.m.Y H:i'),
                        TextEntry::make('locale')->label('Мова сайту')->formatStateUsing(fn ($state): string => strtoupper($state->value)),
                        TextEntry::make('promo_code')->label('Промокод')->placeholder('—'),
                    ]),
                Section::make('Покупець')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('customer')
                            ->label('ПІБ')
                            ->state(fn (Order $record): string => $record->customerName()),
                        TextEntry::make('phone')
                            ->label('Телефон')
                            ->formatStateUsing(fn (string $state): string => Phone::format($state))
                            ->copyable(),
                        TextEntry::make('email')->label('Email')->placeholder('—')->copyable(),
                        IconEntry::make('do_not_call')->label('Не телефонувати')->boolean(),
                        TextEntry::make('comment')->label('Коментар')->placeholder('—')->columnSpan(2),
                    ]),
                Section::make('Доставка')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('delivery_method')->label('Спосіб'),
                        TextEntry::make('address')
                            ->label('Адреса')
                            ->state(fn (Order $record): string => $record->deliveryAddress())
                            ->columnSpan(2),
                    ]),
                Section::make('Склад')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->hiddenLabel()
                            ->columns(6)
                            ->schema([
                                TextEntry::make('product_name')->label('Товар')->columnSpan(2),
                                TextEntry::make('sku')->label('Артикул'),
                                TextEntry::make('details')
                                    ->label('Фасовка / помел')
                                    ->state(fn (OrderItem $record): string => implode(' · ', array_filter([$record->size_label, $record->grind_name]))),
                                TextEntry::make('quantity')
                                    ->label('Кількість')
                                    ->formatStateUsing(fn (int $state, OrderItem $record): string => "{$state} × ".Money::format($record->unit_price)),
                                TextEntry::make('total')->label('Сума')->formatStateUsing($money),
                            ]),
                        TextEntry::make('subtotal')->label('Товари')->formatStateUsing($money)->inlineLabel(),
                        TextEntry::make('discount_total')->label('Знижка')->formatStateUsing($money)->inlineLabel(),
                        TextEntry::make('total')->label('До сплати')->formatStateUsing($money)->weight('bold')->inlineLabel(),
                    ]),
                Section::make('Історія статусів')
                    ->collapsible()
                    ->schema([
                        RepeatableEntry::make('statusChanges')
                            ->hiddenLabel()
                            ->columns(4)
                            ->schema([
                                TextEntry::make('created_at')->label('Коли')->dateTime('d.m.Y H:i'),
                                TextEntry::make('to_status')
                                    ->label('Статус')
                                    ->badge(),
                                TextEntry::make('user.name')->label('Хто')->placeholder('Покупець / система'),
                                TextEntry::make('comment')->label('Коментар')->placeholder('—'),
                            ]),
                    ]),
            ])
            ->columns(1);
    }
}
