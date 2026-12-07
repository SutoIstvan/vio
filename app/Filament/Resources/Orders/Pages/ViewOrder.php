<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Models\User;
use App\Support\Orders\InvalidOrderTransition;
use App\Support\Orders\OrderStateMachine;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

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
}
