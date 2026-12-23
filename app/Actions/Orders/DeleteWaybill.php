<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Support\NovaPoshta\NovaPoshtaClient;
use App\Support\NovaPoshta\NovaPoshtaException;
use App\Support\Orders\OrderStateMachine;

/**
 * Deletes the waybill of an order that hasn't been handed over yet (Nova
 * Poshta refuses otherwise) and puts the order back to processing, so a
 * new waybill can be made.
 */
class DeleteWaybill
{
    public function __construct(protected NovaPoshtaClient $client, protected OrderStateMachine $stateMachine) {}

    /**
     * @throws NovaPoshtaException
     */
    public function handle(Order $order, ?User $by = null): Order
    {
        if ($order->ttn_ref === null || $order->status !== OrderStatus::Shipped) {
            throw new NovaPoshtaException("Замовлення №{$order->number}: видалити можна лише ТТН відправлення, яке ще не в дорозі.");
        }

        $this->client->call('InternetDocument', 'delete', ['DocumentRefs' => $order->ttn_ref]);

        $ttn = $order->ttn;
        $order->forceFill([
            'ttn' => null,
            'ttn_ref' => null,
            'np_delivery_cost' => null,
            'np_status_code' => null,
            'np_status_text' => null,
            'np_status_updated_at' => null,
            'np_scan_sheet_ref' => null,
            'np_scan_sheet_number' => null,
        ])->save();

        $this->stateMachine->transition($order, OrderStatus::Processing, "ТТН {$ttn} видалено", $by);

        return $order;
    }
}
