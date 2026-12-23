<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\NovaPoshta\NovaPoshtaClient;
use App\Support\NovaPoshta\NovaPoshtaException;
use Carbon\CarbonImmutable;

/**
 * Puts waybills not handed over yet into one Nova Poshta registry
 * (реєстр), printed and handed over together with the parcels.
 */
class CreateScanSheet
{
    public function __construct(protected NovaPoshtaClient $client) {}

    /**
     * @param  iterable<Order>  $orders
     * @return array{ref: string, number: string, orders: list<Order>}
     *
     * @throws NovaPoshtaException when no order fits or Nova Poshta refuses
     */
    public function handle(iterable $orders): array
    {
        $fitting = [];

        foreach ($orders as $order) {
            if ($order->ttn_ref !== null && $order->np_scan_sheet_ref === null && $order->status === OrderStatus::Shipped) {
                $fitting[] = $order;
            }
        }

        if ($fitting === []) {
            throw new NovaPoshtaException('Серед обраних немає відправлених замовлень з ТТН поза реєстром.');
        }

        $sheet = $this->client->call('ScanSheet', 'insertDocuments', [
            'DocumentRefs' => array_map(fn (Order $order): string => (string) $order->ttn_ref, $fitting),
            'Date' => CarbonImmutable::now()->format('d.m.Y'),
        ])[0] ?? [];

        $ref = $sheet['Ref'] ?? null;
        $number = $sheet['Number'] ?? null;

        if (! is_string($ref) || $ref === '' || ! is_string($number)) {
            $errors = array_values(array_filter((array) ($sheet['Errors'] ?? []), is_string(...)));

            throw NovaPoshtaException::refused('ScanSheet.insertDocuments', $errors);
        }

        foreach ($fitting as $order) {
            $order->forceFill(['np_scan_sheet_ref' => $ref, 'np_scan_sheet_number' => $number])->save();
        }

        return ['ref' => $ref, 'number' => $number, 'orders' => $fitting];
    }
}
