<?php

namespace App\Actions\Orders;

use App\Enums\DeliveryMethod;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Support\NovaPoshta\NovaPoshtaClient;
use App\Support\NovaPoshta\NovaPoshtaException;
use App\Support\NovaPoshta\ParcelDetails;
use App\Support\NovaPoshta\Sender;
use App\Support\Orders\OrderStateMachine;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Makes the Nova Poshta waybill (ТТН) of an order: the buyer becomes a
 * recipient counterparty, the waybill is saved, and the order is shipped.
 * Delivery is paid by the recipient; nothing is collected on delivery.
 */
class CreateWaybill
{
    public function __construct(protected NovaPoshtaClient $client, protected OrderStateMachine $stateMachine) {}

    /**
     * @throws NovaPoshtaException when the order can't get a waybill or Nova Poshta refuses it
     */
    public function handle(Order $order, ParcelDetails $parcel, ?User $by = null): Order
    {
        // A double click must not make two waybills.
        $lock = Cache::lock("waybill:{$order->id}", 60);

        if (! $lock->get()) {
            throw new NovaPoshtaException("Замовлення №{$order->number}: ТТН вже створюється.");
        }

        try {
            return $this->create($order->refresh(), $parcel, $by);
        } finally {
            $lock->release();
        }
    }

    /**
     * @throws NovaPoshtaException
     */
    protected function create(Order $order, ParcelDetails $parcel, ?User $by): Order
    {
        if (! $order->canCreateWaybill()) {
            throw new NovaPoshtaException("Замовлення №{$order->number}: ТТН можна створити лише для підтвердженого замовлення без ТТН.");
        }

        $sender = Sender::fromConfig();
        $cityRef = $order->np_city_ref ?? throw new NovaPoshtaException(
            "Замовлення №{$order->number}: місто введено вручну, без довідника Нової пошти. Створіть ТТН у кабінеті НП.",
        );

        [$recipientRef, $contactRef] = $this->createRecipient($order);

        $properties = [
            'PayerType' => 'Recipient',
            'PaymentMethod' => 'Cash',
            'DateTime' => CarbonImmutable::now()->format('d.m.Y'),
            'CargoType' => 'Parcel',
            'ServiceType' => $order->delivery_method === DeliveryMethod::Courier ? 'WarehouseDoors' : 'WarehouseWarehouse',
            'Weight' => $parcel->weightKg(),
            'SeatsAmount' => '1',
            'Description' => $parcel->description,
            'Cost' => (string) max(1, (int) ceil($parcel->declaredValue / 100)),
            'CitySender' => $sender->cityRef,
            'Sender' => $sender->counterpartyRef,
            'SenderAddress' => $sender->warehouseRef,
            'ContactSender' => $sender->contactRef,
            'SendersPhone' => $sender->phone,
            'CityRecipient' => $cityRef,
            'Recipient' => $recipientRef,
            'RecipientAddress' => $this->recipientAddress($order, $recipientRef),
            'ContactRecipient' => $contactRef,
            'RecipientsPhone' => ltrim($order->phone, '+'),
        ];

        // Parcel lockers take only parcels whose size is given.
        if ($order->delivery_method === DeliveryMethod::Postomat) {
            $properties['OptionsSeat'] = [[
                'volumetricVolume' => $parcel->volumetricWeightKg(),
                'volumetricLength' => (string) $parcel->lengthCm,
                'volumetricWidth' => (string) $parcel->widthCm,
                'volumetricHeight' => (string) $parcel->heightCm,
                'weight' => $parcel->weightKg(),
            ]];
        }

        $waybill = $this->client->call('InternetDocument', 'save', $properties)[0]
            ?? throw new NovaPoshtaException('Нова пошта не повернула створену ТТН.');

        $order->forceFill([
            'ttn' => (string) ($waybill['IntDocNumber'] ?? ''),
            'ttn_ref' => (string) ($waybill['Ref'] ?? ''),
            'np_delivery_cost' => isset($waybill['CostOnSite']) ? (int) round((float) $waybill['CostOnSite'] * 100) : null,
            'np_status_code' => null,
            'np_status_text' => null,
            'np_status_updated_at' => null,
        ])->save();

        if ($order->status === OrderStatus::Confirmed) {
            $this->stateMachine->transition($order, OrderStatus::Processing, null, $by);
        }

        $this->stateMachine->transition($order, OrderStatus::Shipped, "ТТН {$order->ttn}", $by);

        return $order;
    }

    /**
     * The buyer as a Nova Poshta private-person recipient.
     *
     * @return array{0: string, 1: string} the counterparty and contact person refs
     *
     * @throws NovaPoshtaException
     */
    protected function createRecipient(Order $order): array
    {
        $recipient = $this->client->call('Counterparty', 'save', array_filter([
            'CounterpartyProperty' => 'Recipient',
            'CounterpartyType' => 'PrivatePerson',
            'FirstName' => $order->first_name,
            'LastName' => $order->last_name,
            'MiddleName' => $order->middle_name,
            'Phone' => ltrim($order->phone, '+'),
            'Email' => $order->email,
        ], fn (?string $value): bool => $value !== null && $value !== ''))[0] ?? [];

        $recipientRef = $recipient['Ref'] ?? null;
        $contactRef = $recipient['ContactPerson']['data'][0]['Ref'] ?? null;

        if (! is_string($recipientRef) || ! is_string($contactRef)) {
            throw new NovaPoshtaException('Нова пошта не створила отримувача.');
        }

        return [$recipientRef, $contactRef];
    }

    /**
     * The branch or parcel locker, or a street address made for the courier.
     *
     * @throws NovaPoshtaException
     */
    protected function recipientAddress(Order $order, string $recipientRef): string
    {
        if ($order->delivery_method->toPickupPoint()) {
            return $order->np_warehouse_ref ?? throw new NovaPoshtaException(
                "Замовлення №{$order->number}: відділення введено вручну, без довідника Нової пошти. Створіть ТТН у кабінеті НП.",
            );
        }

        $address = $this->client->call('Address', 'save', array_filter([
            'CounterpartyRef' => $recipientRef,
            'StreetRef' => $order->np_street_ref ?? throw new NovaPoshtaException(
                "Замовлення №{$order->number}: вулицю введено вручну, без довідника Нової пошти. Створіть ТТН у кабінеті НП.",
            ),
            'BuildingNumber' => $order->np_house,
            'Flat' => $order->np_flat,
        ], fn (?string $value): bool => $value !== null && $value !== ''))[0] ?? [];

        return is_string($address['Ref'] ?? null) ? $address['Ref'] : throw new NovaPoshtaException('Нова пошта не створила адресу отримувача.');
    }
}
