<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Actions\Orders\ConfirmBackorder;
use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\WaybillActions;
use App\Filament\Support\LocalizedFields;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Support\Money;
use App\Support\NovaPoshta\PrintForm;
use App\Support\Orders\InvalidOrderTransition;
use App\Support\Orders\OrderStateMachine;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

/**
 * @property Order $record
 */
class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string
    {
        return "Замовлення №{$this->record->number}";
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->confirmBackorderAction(),
            WaybillActions::create(),
            ActionGroup::make([
                WaybillActions::print(PrintForm::Marking),
                WaybillActions::print(PrintForm::Waybill),
                WaybillActions::print(PrintForm::ScanSheet),
                WaybillActions::track(),
                WaybillActions::delete(),
            ])
                ->label('Нова пошта')
                ->icon(Heroicon::OutlinedTruck)
                ->color('gray')
                ->button()
                ->visible(fn (): bool => $this->record->ttn !== null),
            Action::make('changeStatus')
                ->label('Змінити статус')
                ->icon(Heroicon::OutlinedArrowPath)
                ->visible(fn (): bool => $this->record->status->next() !== [])
                ->schema([
                    Select::make('status')
                        ->label('Новий статус')
                        ->options(fn (): array => collect($this->record->status->next())
                            ->mapWithKeys(fn (OrderStatus $status): array => [$status->value => $status->getLabel()])
                            ->all())
                        ->required(),
                    Textarea::make('comment')
                        ->label('Коментар')
                        ->rows(2)
                        ->maxLength(1000),
                ])
                ->action(function (array $data): void {
                    $user = auth()->user();

                    try {
                        app(OrderStateMachine::class)->transition(
                            $this->record,
                            OrderStatus::from($data['status']),
                            $data['comment'] ?: null,
                            $user instanceof User ? $user : null,
                        );
                    } catch (InvalidOrderTransition $exception) {
                        Notification::make()->title($exception->getMessage())->danger()->send();

                        return;
                    }

                    $this->record->refresh();
                    Notification::make()->title('Статус змінено')->success()->send();
                }),
        ];
    }

    /**
     * "Goods arrived": the manager confirms or corrects the prices of the
     * goods on order, and the order goes on to payment.
     */
    protected function confirmBackorderAction(): Action
    {
        return Action::make('confirmBackorder')
            ->label('Товар надійшов')
            ->icon(Heroicon::OutlinedInboxArrowDown)
            ->color('success')
            ->visible(fn (): bool => $this->record->status === OrderStatus::AwaitingStock)
            ->modalHeading('Товар під замовлення надійшов')
            ->modalDescription('Підтвердьте ціни товарів під замовлення. Якщо ціна змінилася — погодьте її з покупцем: суму замовлення буде перераховано, і воно піде далі, до оплати.')
            ->modalSubmitActionLabel('Підтвердити')
            ->fillForm(fn (): array => $this->backorderItems()
                ->mapWithKeys(fn (OrderItem $item): array => ["price_{$item->id}" => $item->unit_price])
                ->all())
            ->schema(fn (): array => [
                ...$this->backorderItems()->map(fn (OrderItem $item): TextInput => LocalizedFields::money("price_{$item->id}", sprintf(
                    '%s · %s шт.',
                    implode(' · ', array_filter([$item->product_name, $item->size_label, $item->grind_name])),
                    $item->quantity,
                ))
                    ->required()
                    ->helperText('Ціна за одиницю на момент замовлення: '.Money::format($item->unit_price)))->all(),
                Textarea::make('comment')
                    ->label('Коментар')
                    ->rows(2)
                    ->maxLength(1000),
            ])
            ->action(function (array $data): void {
                $user = auth()->user();
                $prices = $this->backorderItems()
                    ->mapWithKeys(fn (OrderItem $item): array => [$item->id => (int) $data["price_{$item->id}"]])
                    ->all();

                try {
                    app(ConfirmBackorder::class)->handle(
                        $this->record,
                        $prices,
                        $data['comment'] ?: null,
                        $user instanceof User ? $user : null,
                    );
                } catch (InvalidOrderTransition $exception) {
                    Notification::make()->title($exception->getMessage())->danger()->send();

                    return;
                }

                $this->record->refresh();
                Notification::make()->title('Ціни підтверджено')->success()->send();
            });
    }

    /**
     * @return Collection<int, OrderItem>
     */
    protected function backorderItems(): Collection
    {
        return $this->record->items->where('is_backorder', true)->values();
    }
}
