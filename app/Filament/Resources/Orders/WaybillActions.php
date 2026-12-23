<?php

namespace App\Filament\Resources\Orders;

use App\Actions\Orders\CreateScanSheet;
use App\Actions\Orders\CreateWaybill;
use App\Actions\Orders\DeleteWaybill;
use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Support\NovaPoshta\NovaPoshtaException;
use App\Support\NovaPoshta\ParcelDetails;
use App\Support\NovaPoshta\PrintForm;
use App\Support\NovaPoshta\ShipmentTracker;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

/**
 * Nova Poshta actions of the order card and the order list: make, print,
 * track and delete waybills, put them into a registry.
 */
final class WaybillActions
{
    public static function create(): Action
    {
        return Action::make('createWaybill')
            ->label('Створити ТТН')
            ->icon(Heroicon::OutlinedTruck)
            ->visible(fn (Order $record): bool => $record->canCreateWaybill())
            ->modalHeading('Нова ТТН')
            ->modalDescription('Доставку сплачує отримувач. Перевірте вагу й оголошену вартість.')
            ->modalSubmitActionLabel('Створити')
            ->fillForm(function (Order $record): array {
                $parcel = ParcelDetails::forOrder($record);

                return [
                    'weight' => round($parcel->weightGrams / 1000, 2),
                    'declared_value' => (int) ceil($parcel->declaredValue / 100),
                    'description' => $parcel->description,
                    'length' => $parcel->lengthCm,
                    'width' => $parcel->widthCm,
                    'height' => $parcel->heightCm,
                ];
            })
            ->schema(fn (Order $record): array => [
                Grid::make(2)->schema([
                    TextInput::make('weight')
                        ->label('Вага, кг')
                        ->numeric()
                        ->minValue(0.1)
                        ->maxValue(30)
                        ->step(0.01)
                        ->required(),
                    TextInput::make('declared_value')
                        ->label('Оголошена вартість, ₴')
                        ->integer()
                        ->minValue(1)
                        ->required(),
                ]),
                TextInput::make('description')
                    ->label('Опис вмісту')
                    ->maxLength(100)
                    ->required(),
                Grid::make(3)
                    ->visible($record->delivery_method === DeliveryMethod::Postomat)
                    ->schema([
                        TextInput::make('length')->label('Довжина, см')->integer()->minValue(1)->required(),
                        TextInput::make('width')->label('Ширина, см')->integer()->minValue(1)->required(),
                        TextInput::make('height')->label('Висота, см')->integer()->minValue(1)->required(),
                    ]),
            ])
            ->action(function (Order $record, array $data, Action $action): void {
                $defaults = ParcelDetails::forOrder($record);
                $parcel = new ParcelDetails(
                    weightGrams: (int) round((float) $data['weight'] * 1000),
                    declaredValue: (int) $data['declared_value'] * 100,
                    description: (string) $data['description'],
                    lengthCm: (int) ($data['length'] ?? $defaults->lengthCm),
                    widthCm: (int) ($data['width'] ?? $defaults->widthCm),
                    heightCm: (int) ($data['height'] ?? $defaults->heightCm),
                );

                try {
                    app(CreateWaybill::class)->handle($record, $parcel, self::manager());
                } catch (NovaPoshtaException $exception) {
                    Notification::make()->title('ТТН не створено')->body($exception->getMessage())->danger()->persistent()->send();
                    $action->halt();
                }

                Notification::make()->title("ТТН {$record->ttn} створено")->success()->send();
            });
    }

    public static function print(PrintForm $form): Action
    {
        return Action::make('print'.ucfirst($form->name))
            ->label('Друк: '.$form->label())
            ->icon(Heroicon::OutlinedPrinter)
            ->color('gray')
            ->visible(fn (Order $record): bool => $form === PrintForm::ScanSheet ? $record->np_scan_sheet_ref !== null : $record->ttn_ref !== null)
            ->url(fn (Order $record): string => self::printUrl($form, [$record->id]), shouldOpenInNewTab: true);
    }

    public static function track(): Action
    {
        return Action::make('trackWaybill')
            ->label('Оновити статус НП')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('gray')
            ->visible(fn (Order $record): bool => $record->ttn !== null)
            ->action(function (Order $record): void {
                try {
                    app(ShipmentTracker::class)->track([$record]);
                } catch (NovaPoshtaException $exception) {
                    Notification::make()->title($exception->getMessage())->danger()->send();

                    return;
                }

                Notification::make()->title('Статус НП: '.($record->np_status_text ?? 'невідомо'))->success()->send();
            });
    }

    public static function delete(): Action
    {
        return Action::make('deleteWaybill')
            ->label('Видалити ТТН')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->visible(fn (Order $record): bool => $record->ttn_ref !== null && $record->status === OrderStatus::Shipped)
            ->requiresConfirmation()
            ->modalHeading(fn (Order $record): string => "Видалити ТТН {$record->ttn}?")
            ->modalDescription('Нова пошта дозволяє видалити ТТН, доки посилку не передано. Замовлення повернеться у статус «Обсмажуємо / збираємо».')
            ->action(function (Order $record): void {
                try {
                    app(DeleteWaybill::class)->handle($record, self::manager());
                } catch (NovaPoshtaException $exception) {
                    Notification::make()->title('ТТН не видалено')->body($exception->getMessage())->danger()->persistent()->send();

                    return;
                }

                Notification::make()->title('ТТН видалено')->success()->send();
            });
    }

    /**
     * Waybills with the default parcel for every chosen order that can
     * have one; the rest are listed with the reason.
     */
    public static function createMany(): BulkAction
    {
        return BulkAction::make('createWaybills')
            ->label('Створити ТТН')
            ->icon(Heroicon::OutlinedTruck)
            ->requiresConfirmation()
            ->modalDescription('ТТН створюються з вагою й вартістю за замовчуванням, доставку сплачує отримувач. Замовлення без підтвердження або з ТТН пропускаються.')
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records): void {
                $created = [];
                $failed = [];

                foreach ($records->whereInstanceOf(Order::class) as $order) {
                    if (! $order->canCreateWaybill()) {
                        continue;
                    }

                    try {
                        app(CreateWaybill::class)->handle($order, ParcelDetails::forOrder($order), self::manager());
                        $created[] = $order->id;
                    } catch (NovaPoshtaException $exception) {
                        $failed[] = $exception->getMessage();
                    }
                }

                $notification = Notification::make()
                    ->title('Створено ТТН: '.count($created))
                    ->body($failed === [] ? null : implode("\n", $failed))
                    ->status($failed === [] ? 'success' : 'warning')
                    ->persistent();

                if ($created !== []) {
                    $notification->actions([
                        Action::make('printMarkings')
                            ->label('Друк маркувань')
                            ->button()
                            ->url(self::printUrl(PrintForm::Marking, $created), shouldOpenInNewTab: true),
                    ]);
                }

                $notification->send();
            });
    }

    /**
     * One PDF with the waybills or labels of all chosen orders.
     */
    public static function printMany(PrintForm $form): BulkAction
    {
        return BulkAction::make('print'.ucfirst($form->name).'s')
            ->label('Друк: '.$form->label())
            ->icon(Heroicon::OutlinedPrinter)
            ->color('gray')
            ->action(function (Collection $records) use ($form): void {
                $ids = array_values($records->whereInstanceOf(Order::class)->whereNotNull('ttn_ref')->map(fn (Order $order): int => $order->id)->all());

                if ($ids === []) {
                    Notification::make()->title('Серед обраних немає замовлень з ТТН')->warning()->send();

                    return;
                }

                Notification::make()
                    ->title('PDF готовий до друку: '.count($ids).' ТТН')
                    ->success()
                    ->actions([
                        Action::make('open')
                            ->label('Відкрити PDF')
                            ->button()
                            ->url(self::printUrl($form, $ids), shouldOpenInNewTab: true),
                    ])
                    ->send();
            });
    }

    public static function createScanSheet(): BulkAction
    {
        return BulkAction::make('createScanSheet')
            ->label('Створити реєстр')
            ->icon(Heroicon::OutlinedClipboardDocumentList)
            ->color('gray')
            ->requiresConfirmation()
            ->modalDescription('До реєстру потрапляють відправлені замовлення з ТТН, які ще не в реєстрі.')
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records): void {
                try {
                    $sheet = app(CreateScanSheet::class)->handle($records->whereInstanceOf(Order::class));
                } catch (NovaPoshtaException $exception) {
                    Notification::make()->title('Реєстр не створено')->body($exception->getMessage())->danger()->persistent()->send();

                    return;
                }

                Notification::make()
                    ->title("Реєстр {$sheet['number']}: ".count($sheet['orders']).' ТТН')
                    ->success()
                    ->persistent()
                    ->actions([
                        Action::make('printScanSheet')
                            ->label('Друк реєстру')
                            ->button()
                            ->url(self::printUrl(PrintForm::ScanSheet, [$sheet['orders'][0]->id]), shouldOpenInNewTab: true),
                    ])
                    ->send();
            });
    }

    /**
     * @param  list<int>  $orderIds
     */
    public static function printUrl(PrintForm $form, array $orderIds): string
    {
        return route('filament.admin.np.print', ['form' => $form, 'orders' => implode(',', $orderIds)]);
    }

    protected static function manager(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }
}
