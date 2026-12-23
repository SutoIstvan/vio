<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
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
                        TextEntry::make('backorder_days')
                            ->label('Товар під замовлення')
                            ->visible(fn (Order $record): bool => $record->backorder_days !== null)
                            ->formatStateUsing(fn (Order $record): string => "до {$record->backorder_days} дн., орієнтовно до ".$record->backorderDueOn()?->format('d.m.Y'))
                            ->helperText(fn (Order $record): ?string => $record->status === OrderStatus::AwaitingStock
                                ? 'Зателефонуйте покупцю щодо ціни та наявності. Коли товар надійде — «Товар надійшов».'
                                : null),
                        TextEntry::make('parent.number')
                            ->label('Наявна частина замовлення')
                            ->visible(fn (Order $record): bool => $record->parent_id !== null)
                            ->formatStateUsing(fn (int|string $state): string => "№{$state}")
                            ->helperText('Покупець попросив надіслати товари в наявності одразу, окремою посилкою.')
                            ->url(fn (Order $record): ?string => $record->parent === null ? null : OrderResource::getUrl('view', ['record' => $record->parent])),
                        TextEntry::make('children')
                            ->label('Товари під замовлення')
                            ->visible(fn (Order $record): bool => $record->children->isNotEmpty())
                            ->state(fn (Order $record): string => $record->children->map(fn (Order $child): string => "№{$child->number}")->implode(', '))
                            ->helperText('Окреме замовлення: відправляється, коли товар надійде.')
                            ->url(fn (Order $record): ?string => ($child = $record->children->first()) === null ? null : OrderResource::getUrl('view', ['record' => $child])),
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
                        TextEntry::make('ttn')
                            ->label('ТТН')
                            ->placeholder('ще не створено')
                            ->copyable()
                            ->url(fn (Order $record): ?string => $record->trackingUrl(), shouldOpenInNewTab: true),
                        TextEntry::make('np_status_text')
                            ->label('Статус у Новій пошті')
                            ->placeholder('—')
                            ->helperText(fn (Order $record): ?string => $record->np_status_updated_at?->format('d.m.Y H:i')),
                        TextEntry::make('np_delivery_cost')
                            ->label('Вартість доставки (сплачує отримувач)')
                            ->placeholder('—')
                            ->formatStateUsing($money),
                        TextEntry::make('np_scan_sheet_number')
                            ->label('Реєстр')
                            ->placeholder('—')
                            ->visible(fn (Order $record): bool => $record->np_scan_sheet_number !== null),
                    ]),
                Section::make('Склад')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->hiddenLabel()
                            ->columns(7)
                            ->schema([
                                TextEntry::make('product_name')->label('Товар')->columnSpan(2),
                                TextEntry::make('sku')->label('Артикул'),
                                TextEntry::make('details')
                                    ->label('Фасовка / помел')
                                    ->state(fn (OrderItem $record): string => implode(' · ', array_filter([$record->size_label, $record->grind_name]))),
                                TextEntry::make('is_backorder')
                                    ->label('Наявність')
                                    ->badge()
                                    ->formatStateUsing(fn (bool $state): string => $state ? 'Під замовлення' : 'В наявності')
                                    ->color(fn (bool $state): string => $state ? 'info' : 'success'),
                                TextEntry::make('quantity')
                                    ->label('Кількість')
                                    ->formatStateUsing(fn (int $state, OrderItem $record): string => "{$state} × ".Money::format($record->unit_price)),
                                TextEntry::make('total')->label('Сума')->formatStateUsing($money),
                            ]),
                        TextEntry::make('subtotal')->label('Товари')->formatStateUsing($money)->inlineLabel(),
                        TextEntry::make('discount_total')->label('Знижка')->formatStateUsing($money)->inlineLabel(),
                        TextEntry::make('total')
                            ->label(fn (Order $record): string => $record->status === OrderStatus::AwaitingStock ? 'До сплати (орієнтовно)' : 'До сплати')
                            ->formatStateUsing($money)
                            ->weight('bold')
                            ->inlineLabel()
                            ->helperText(fn (Order $record): ?string => $record->status === OrderStatus::AwaitingStock
                                ? 'Ціни товарів під замовлення ще не підтверджено.'
                                : null),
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
